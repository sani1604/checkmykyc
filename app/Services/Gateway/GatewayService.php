<?php

namespace App\Services\Gateway;

use App\Enums\TransactionStatus;
use App\Enums\WalletTransactionType;
use App\Models\ApiKey;
use App\Models\ApiLog;
use App\Models\ApiService;
use App\Models\Organisation;
use App\Models\PricingRule;
use App\Models\ProviderApiMapping;
use App\Models\Transaction;
use App\Services\Routing\Router;
use App\Services\Security\Redactor;
use App\Services\Wallet\InsufficientBalanceException;
use App\Services\Wallet\WalletService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * API gateway pipeline (PRD §6).
 *
 * Charge-first settlement: the wallet is debited idempotently before the
 * upstream call; any non-billable outcome is refunded automatically.
 * Failover happens ONLY on technical failures (connection, 5xx, provider
 * rate-limit) — never on a business rejection (PRD §4 normalisation).
 */
class GatewayService
{
    /** Envelope metadata — customers always see the CheckYourKYC identity. */
    public const META = ['provider' => 'allsandbox', 'api_version' => 'v1'];

    public function __construct(
        private readonly WalletService $wallets,
        private readonly Router $router,
    ) {
    }

    /**
     * @param  array<string, mixed>  $payload  already-validated customer payload
     * @return array{0:int, 1:array<string, mixed>, 2:array<string, string>} [http status, envelope, headers]
     */
    public function execute(ApiService $service, array $payload, ApiKey $key, Organisation $org, string $ip): array
    {
        $publicId = 'as_req_'.Str::uuid()->toString();
        $idempotency = $this->idempotencyKey();

        // ── Idempotent replay (PRD §9) ────────────────────────────────────────
        if ($idempotency !== null) {
            $original = Transaction::where('organisation_id', $org->id)
                ->where('idempotency_key', $idempotency)
                ->whereNotNull('response_snapshot')
                ->latest('id')
                ->first();
            if ($original !== null) {
                $envelope = $original->response_snapshot;
                $envelope['meta'] = array_merge($envelope['meta'] ?? [], self::META, ['idempotent_replay' => true]);

                return [(int) ($original->response_http_status ?? 200), $envelope, ['X-Idempotent-Replay' => 'true']];
            }
        }

        // ── Rate limit: per API key AND per organisation (step 4) ─────────────
        $limit = max(1, (int) $org->rate_limit_per_min);
        $keyBucket = "gateway:key:{$key->id}:{$key->type->value}";
        $orgBucket = "gateway:org:{$org->id}";
        if (RateLimiter::tooManyAttempts($keyBucket, $limit) || RateLimiter::tooManyAttempts($orgBucket, $limit)) {
            $retry = max(1, min(
                RateLimiter::availableIn($keyBucket) ?: 60,
                RateLimiter::availableIn($orgBucket) ?: 60,
            ));

            return [429, $this->errorEnvelope($publicId, 'RATE_LIMITED', "Rate limit exceeded — max {$limit} requests per minute."), ['Retry-After' => (string) $retry]];
        }
        RateLimiter::hit($keyBucket, 60);
        RateLimiter::hit($orgBucket, 60);

        // ── Service enabled + category permission (steps 2, 8) ────────────────
        if ($service->status !== 'enabled') {
            return [404, $this->errorEnvelope($publicId, 'SERVICE_DISABLED', 'This API is not enabled on your account.'), []];
        }
        $allowed = $org->allowed_categories;
        if (! empty($allowed) && ! in_array($service->category_id, array_map('intval', $allowed), true)) {
            return [403, $this->errorEnvelope($publicId, 'PERMISSION', 'Your account does not have access to this API category.'), []];
        }

        // ── Pricing ladder: customer → customer_group → api → default ────────
        [$price, $pricingSnapshot] = $this->resolvePrice($service, $org);

        // ── Balance check (step 7) before reserving funds ─────────────────────
        $wallet = $this->wallets->ensureFor($org);
        if (((float) $wallet->balance - (float) $wallet->locked_amount) < $price - 1e-9) {
            return [402, $this->errorEnvelope($publicId, 'INSUFFICIENT_BALANCE', 'Wallet balance is below the required amount for this request. Please add credit.'), []];
        }

        // ── Route: ordered provider chain (step 10) ───────────────────────────
        $chain = $this->router->chain($service);
        if ($chain->isEmpty()) {
            return [502, $this->errorEnvelope($publicId, 'PROVIDER_ERROR', 'No provider is currently available for this API.'), []];
        }

        // ── Charge first (step 11) — idempotent on Idempotency-Key ────────────
        $walletKey = 'org:'.$org->id.':'.($idempotency ?? $publicId);
        try {
            $debit = $this->wallets->debit($org, $price, [
                'idempotency_key' => $walletKey,
                'reference_type' => 'api_service',
                'reference_id' => $service->id,
                'request_id' => $publicId,
                'api_key_id' => $key->id,
                'note' => 'Gateway charge: '.$service->slug,
            ]);
        } catch (InsufficientBalanceException) {
            return [402, $this->errorEnvelope($publicId, 'INSUFFICIENT_BALANCE', 'Wallet balance is below the required amount for this request. Please add credit.'), []];
        }

        // ── Provider attempts with failover (steps 12–14) ─────────────────────
        $t0 = hrtime(true);
        $attempts = [];
        $failoverCount = 0;
        $outcome = null;
        $classification = null;
        $mappingUsed = null;
        $providerLatency = null;

        foreach ($chain as $index => $mapping) {
            if ($index > 0) {
                $failoverCount++;
            }
            try {
                $call = $this->callProvider($mapping, $payload);
            } catch (ConnectionException $e) {
                $attempts[] = [
                    'provider' => $mapping->provider->code,
                    'outcome' => 'technical_failure',
                    'error' => Str::limit($e->getMessage(), 160),
                ];

                continue;
            }

            $classification = $this->classify($call['http'], $call['body']);
            $attempts[] = [
                'provider' => $mapping->provider->code,
                'http' => $call['http'],
                'latency_ms' => $call['latency_ms'],
                'outcome' => $classification,
            ];

            if ($classification === 'technical_failure') {
                continue; // failover to the next eligible provider
            }

            $outcome = $call;
            $mappingUsed = $mapping;
            $providerLatency = $call['latency_ms'];
            break; // business/validation outcomes never failover
        }

        $totalLatency = (int) ((hrtime(true) - $t0) / 1_000_000);

        // ── Every attempt failed technically → refund + 502 ───────────────────
        if ($classification === null || $outcome === null) {
            $this->autoRefund($org, $price, $walletKey, $publicId, $service);

            $envelope = $this->errorEnvelope($publicId, 'PROVIDER_ERROR', 'All upstream providers are currently unavailable. You have not been charged.');

            $this->record($service, $org, $key, $mappingUsed, [
                'public_request_id' => $publicId,
                'status' => TransactionStatus::ProviderError,
                'billable' => false,
                'refund_status' => $price > 0 ? 'auto_refunded' : null,
                'attempts' => $attempts,
                'failover_count' => $failoverCount,
                'latency_ms' => $totalLatency,
                'provider_latency_ms' => $providerLatency,
                'envelope' => $envelope,
                'http' => 502,
                'ip' => $ip,
                'payload' => $payload,
                'price' => $price,
                'wallet_debit_id' => $debit->id,
                'idempotency' => $idempotency,
                'pricing_snapshot' => $pricingSnapshot,
            ]);

            return [502, $envelope, []];
        }

        // ── Billability (step 15) ─────────────────────────────────────────────
        $billable = match ($classification) {
            'success' => true,
            'business_rejection' => (bool) $service->is_billable_on_failure,
            default => false,
        };
        $refundStatus = null;
        if (! $billable && $price > 0) {
            $this->autoRefund($org, $price, $walletKey, $publicId, $service);
            $refundStatus = 'auto_refunded';
        }

        // ── Normalise response (step 16): strip @entity, apply mapping ────────
        $data = $this->normaliseData($outcome['body'], $mappingUsed?->endpoint->response_mapping);

        if ($classification === 'success') {
            $http = 200;
            $envelope = [
                'success' => true,
                'request_id' => $publicId,
                'data' => $data,
                'meta' => self::META,
            ];
            $status = TransactionStatus::Success;
        } else {
            $http = 200; // a completed verification is always a valid API response
            $code = $classification === 'business_rejection' ? 'BUSINESS_REJECTION' : 'VALIDATION_FAILURE';
            $message = $classification === 'business_rejection'
                ? (string) ($data['status_description'] ?? $data['remarks'] ?? 'Verification did not pass.')
                : 'Upstream rejected the request: '.(string) ($data['message'] ?? 'invalid input');
            $envelope = [
                'success' => false,
                'request_id' => $publicId,
                'error' => ['code' => $code, 'message' => $message],
                'data' => $data,
                'meta' => self::META,
            ];
            $status = $classification === 'business_rejection'
                ? TransactionStatus::BusinessRejection
                : TransactionStatus::ValidationFailed;
        }

        $this->record($service, $org, $key, $mappingUsed, [
            'public_request_id' => $publicId,
            'status' => $status,
            'billable' => $billable,
            'refund_status' => $refundStatus,
            'attempts' => $attempts,
            'failover_count' => $failoverCount,
            'latency_ms' => $totalLatency,
            'provider_latency_ms' => $providerLatency,
            'envelope' => $envelope,
            'http' => $http,
            'ip' => $ip,
            'payload' => $payload,
            'price' => $price,
            'wallet_debit_id' => $debit->id,
            'idempotency' => $idempotency,
            'pricing_snapshot' => $pricingSnapshot,
        ]);

        return [$http, $envelope, []];
    }

    // ── Provider I/O ──────────────────────────────────────────────────────────

    /**
     * @return array{http:int, body:array<string, mixed>, latency_ms:int}
     */
    private function callProvider(ProviderApiMapping $mapping, array $payload): array
    {
        $provider = $mapping->provider;
        $endpoint = $mapping->endpoint;

        $credentials = $provider->credentials ?? [];
        if (is_string($credentials)) {
            $credentials = json_decode($credentials, true) ?: [];
        }
        $headers = array_merge($credentials, $endpoint->auth_overrides ?? [], [
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ]);

        $url = rtrim((string) $provider->base_url, '/').'/'.ltrim((string) $endpoint->endpoint_path, '/');
        $body = $this->transformRequest($payload, $endpoint->request_mapping);
        $timeout = max(1, (int) ceil(((int) ($endpoint->timeout_ms ?? $provider->timeout_ms ?? 8000)) / 1000));

        $start = hrtime(true);
        $response = Http::withHeaders($headers)->timeout($timeout)->post($url, $body);
        $latency = (int) ((hrtime(true) - $start) / 1_000_000);

        return [
            'http' => $response->status(),
            'body' => $response->json() ?? [],
            'latency_ms' => $latency,
        ];
    }

    /**
     * Outcome classification — only these three leave the chain loop:
     * success | business_rejection | technical_failure (failover) | validation_failure.
     *
     * @param  array<string, mixed>  $body
     */
    private function classify(int $http, array $body): string
    {
        if ($http >= 500 || $http === 429) {
            return 'technical_failure';
        }
        if (in_array($http, [401, 403, 404, 405, 408], true)) {
            return 'technical_failure'; // provider config problem — failover eligible
        }
        if ($http >= 400) {
            return 'validation_failure';
        }

        $data = $body['data'] ?? null;
        $code = (int) ($body['code'] ?? 200);
        $status = is_array($data) ? ($data['status'] ?? null) : null;

        if ($status !== null) {
            return $status === 'valid' ? 'success' : 'business_rejection';
        }
        if ($code !== 200) {
            return isset($body['data']) ? 'business_rejection' : 'validation_failure';
        }

        return is_array($data) && ! empty($data) ? 'success' : 'validation_failure';
    }

    // ── Normalisation ─────────────────────────────────────────────────────────

    /**
     * @param  array<string, mixed>  $body
     * @param  array<string, mixed>|null  $responseMapping
     * @return array<string, mixed>
     */
    private function normaliseData(array $body, ?array $responseMapping): array
    {
        if (! empty($responseMapping)) {
            $out = [];
            foreach ($responseMapping as $target => $path) {
                $out[$target] = $this->dotGet($body, (string) $path);
            }

            return $out;
        }

        $source = is_array($body['data'] ?? null) ? $body['data'] : $body;

        return collect($source)
            ->reject(fn ($value, $key) => str_starts_with((string) $key, '@'))
            ->toArray();
    }

    /**
     * @param  array<string, mixed>  $body
     */
    private function dotGet(array $body, string $path): mixed
    {
        $segments = explode('.', $path);
        $current = $body;
        foreach ($segments as $segment) {
            if (! is_array($current) || ! array_key_exists($segment, $current)) {
                return null;
            }
            $current = $current[$segment];
        }

        return $current;
    }

    /**
     * Apply a provider request_mapping: target => source key, or
     * target => ['from' => 'src', 'transform' => 'yes_no'|'string', 'default' => x]
     * or target => ['const' => value].
     *
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>|null  $mapping
     * @return array<string, mixed>
     */
    private function transformRequest(array $payload, ?array $mapping): array
    {
        if (empty($mapping)) {
            return $payload;
        }

        $out = [];
        foreach ($mapping as $target => $spec) {
            if (is_string($spec)) {
                if (array_key_exists($spec, $payload)) {
                    $out[$target] = $payload[$spec];
                }

                continue;
            }
            if (! is_array($spec)) {
                continue;
            }
            if (array_key_exists('const', $spec)) {
                $out[$target] = $spec['const'];

                continue;
            }

            $source = $spec['from'] ?? $target;
            $value = array_key_exists($source, $payload) ? $payload[$source] : ($spec['default'] ?? null);
            if ($value === null) {
                continue;
            }
            $value = match ($spec['transform'] ?? null) {
                'yes_no' => filter_var($value, FILTER_VALIDATE_BOOLEAN) ? 'Y' : 'N',
                'string' => (string) $value,
                default => $value,
            };
            $out[$target] = $value;
        }

        return $out;
    }

    // ── Pricing ───────────────────────────────────────────────────────────────

    /**
     * @return array{0: float, 1: array<string, mixed>} [price, snapshot]
     */
    private function resolvePrice(ApiService $service, Organisation $org): array
    {
        $now = now();
        $rules = PricingRule::where('status', 'active')
            ->where(fn ($q) => $q->whereNull('valid_from')->orWhere('valid_from', '<=', $now))
            ->where(fn ($q) => $q->whereNull('valid_to')->orWhere('valid_to', '>=', $now))
            ->orderBy('priority')
            ->get();

        $chosen = $rules->first(fn ($r) => $r->scope === 'customer' && (int) $r->scope_id === (int) $org->id)
            ?? $rules->first(fn ($r) => $r->scope === 'customer_group')
            ?? $rules->first(fn ($r) => $r->api_service_id === $service->id)
            ?? $rules->first(fn ($r) => $r->scope === 'default');

        $base = (float) $service->base_price;

        if ($chosen === null) {
            return [round($base, 2), ['base_price' => $base, 'mode' => 'fixed_price', 'value' => 0, 'rule_id' => null]];
        }

        $value = (float) $chosen->value;
        $price = match ($chosen->mode) {
            'fixed_price' => $value,
            'fixed_markup' => $base + $value,
            'percent_markup' => $base * (1 + $value / 100),
            default => $base,
        };

        return [round($price, 2), [
            'rule_id' => $chosen->id,
            'scope' => $chosen->scope,
            'scope_id' => $chosen->scope_id,
            'mode' => $chosen->mode,
            'value' => $value,
            'base_price' => $base,
        ]];
    }

    // ── Settlement helpers ────────────────────────────────────────────────────

    private function autoRefund(Organisation $org, float $price, string $walletKey, string $requestId, ApiService $service): void
    {
        if ($price <= 0) {
            return;
        }
        try {
            $this->wallets->credit($org, $price, WalletTransactionType::Refund, [
                'idempotency_key' => $walletKey.':refund',
                'reference_type' => 'api_service',
                'reference_id' => $service->id,
                'request_id' => $requestId,
                'note' => 'Auto-refund: request not billable',
            ]);
        } catch (\Throwable $e) {
            report($e); // never break the customer response on refund failure
        }
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function record(ApiService $service, Organisation $org, ApiKey $key, ?ProviderApiMapping $mapping, array $input): void
    {
        $endpoint = $mapping?->endpoint;
        $providerCost = $endpoint !== null ? (float) ($endpoint->cost_per_call ?? 0) : 0.0;
        $price = (float) $input['price'];

        Transaction::create([
            'public_request_id' => $input['public_request_id'],
            'organisation_id' => $org->id,
            'api_key_id' => $key->id,
            'api_service_id' => $service->id,
            'provider_id' => $mapping?->provider_id,
            'mapping_id' => $mapping?->id,
            'status' => $input['status'],
            'billable' => $input['billable'],
            'provider_cost' => $providerCost,
            'customer_price' => $price,
            'tax_amount' => 0,
            'margin' => round($price - $providerCost, 4),
            'pricing_snapshot' => $input['pricing_snapshot'],
            'wallet_debit_id' => $input['wallet_debit_id'],
            'refund_status' => $input['refund_status'],
            'idempotency_key' => $input['idempotency'],
            'latency_ms' => $input['latency_ms'],
            'provider_latency_ms' => $input['provider_latency_ms'],
            'failover_count' => $input['failover_count'],
            'attempts' => $input['attempts'],
            'response_snapshot' => $input['envelope'],
            'response_http_status' => $input['http'],
            'created_at' => now(),
        ]);

        ApiLog::create([
            'request_id' => $input['public_request_id'],
            'organisation_id' => $org->id,
            'api_service_id' => $service->id,
            'provider_id' => $mapping?->provider_id,
            'status' => $input['status']->value,
            'http_status' => $input['http'],
            'latency_ms' => $input['latency_ms'],
            'request_body' => Redactor::payload($input['payload']),
            'response_body' => Redactor::payload($input['envelope']),
            'error_code' => $input['status'] === TransactionStatus::Success ? null : $input['envelope']['error']['code'] ?? null,
            'ip' => $input['ip'],
            'created_at' => now(),
        ]);
    }

    // ── Envelope helpers ──────────────────────────────────────────────────────

    /**
     * @return array<string, mixed>
     */
    private function errorEnvelope(string $requestId, string $code, string $message): array
    {
        return [
            'success' => false,
            'request_id' => $requestId,
            'error' => ['code' => $code, 'message' => $message],
            'meta' => self::META,
        ];
    }

    private function idempotencyKey(): ?string
    {
        $raw = request()->header('Idempotency-Key');
        if ($raw === null || trim($raw) === '') {
            return null;
        }

        return Str::limit(trim($raw), 128, '');
    }
}

<?php

namespace Tests\Feature;

use App\Enums\ApiKeyType;
use App\Models\ApiKey;
use App\Models\ApiLog;
use App\Models\ApiService;
use App\Models\Organisation;
use App\Models\Provider;
use App\Models\Transaction;
use App\Models\Wallet;
use App\Services\ApiKey\ApiKeyService;
use Database\Seeders\SandboxProviderSeeder;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\RefreshesDatabaseSafely;
use Tests\TestCase;

/**
 * Customer gateway contract (PRD §9) + pipeline (§6) for POST /v1/kyc/pan/verify.
 * All upstream traffic is faked — no real provider is contacted in tests.
 */
class GatewayPanVerifyTest extends TestCase
{
    use RefreshesDatabaseSafely;

    private Organisation $org;

    private string $rawKey;

    private float $startingBalance = 500.0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->refreshDatabaseSafely();

        (new \Database\Seeders\RoleSeeder())->run();
        (new \Database\Seeders\CatalogueSeeder())->run();
        (new \Database\Seeders\ProviderSeeder())->run();
        (new SandboxProviderSeeder())->run();

        $this->org = Organisation::firstOrCreate(
            ['slug' => 'gateway-test-org'],
            [
                'name' => 'Gateway Test Org',
                'legal_name' => 'Gateway Test Org Pvt Ltd',
                'status' => 'active',
                'rate_limit_per_min' => 60,
            ],
        );
        Wallet::firstOrCreate(
            ['organisation_id' => $this->org->id],
            ['balance' => $this->startingBalance, 'currency' => 'INR'],
        );

        $this->rawKey = $this->issueKey('gateway test key');
    }

    private function issueKey(string $name): string
    {
        $issued = app(ApiKeyService::class)->issue($this->org, ApiKeyType::Test, $name);

        return $issued['raw'];
    }

    /** @return array<string, string> */
    private function validPayload(): array
    {
        return [
            'pan' => 'GUCPS1726M',
            'name_as_per_pan' => 'Ashutosh Singh',
            'date_of_birth' => '30/12/1995',
            'consent' => true,
            'reason' => 'For onboarding customers',
        ];
    }

    private function fakeValidUpstream(): void
    {
        Http::fake([
            '*' => Http::response([
                'code' => 200,
                'timestamp' => '2026-12-07T12:00:00.000Z',
                'transaction_id' => '2472b79e-21f8-4982-a410-43d2050a66a3',
                'data' => [
                    'pan' => 'GUCPS1726M',
                    'category' => 'Individual',
                    'status' => 'valid',
                    'status_code' => 'E',
                    'status_description' => 'PAN is valid and details match',
                    'remarks' => '',
                    'name_as_per_pan_match' => true,
                    'date_of_birth_match' => true,
                    'aadhaar_seeding_status' => 'linked',
                    '@entity' => 'in.co.sandbox.kyc.pan_verification.response',
                ],
            ], 200),
        ]);
    }

    // ── Authentication ────────────────────────────────────────────────────────

    public function test_missing_api_key_is_rejected(): void
    {
        Http::fake();
        $response = $this->postJson('/v1/kyc/pan/verify', $this->validPayload());

        $response->assertStatus(401)
            ->assertJsonPath('success', false)
            ->assertJsonPath('error.code', 'UNAUTHORIZED');
        Http::assertNothingSent();
    }

    public function test_invalid_api_key_is_rejected(): void
    {
        Http::fake();
        $response = $this->withHeaders(['X-Api-Key' => 'cyk_test_totally_invalid'])
            ->postJson('/v1/kyc/pan/verify', $this->validPayload());

        $response->assertStatus(401)->assertJsonPath('error.code', 'UNAUTHORIZED');
    }

    public function test_revoked_api_key_is_rejected(): void
    {
        Http::fake();
        ApiKey::where('key_hash', hash('sha256', $this->rawKey))
            ->update(['revoked_at' => now()]);

        $response = $this->withHeaders(['Authorization' => 'Bearer '.$this->rawKey])
            ->postJson('/v1/kyc/pan/verify', $this->validPayload());

        $response->assertStatus(401)->assertJsonPath('error.code', 'API_KEY_REVOKED');
        Http::assertNothingSent();
    }

    public function test_suspended_organisation_is_rejected(): void
    {
        Http::fake();
        $this->org->update(['status' => 'suspended']);

        $response = $this->withHeaders(['X-Api-Key' => $this->rawKey])
            ->postJson('/v1/kyc/pan/verify', $this->validPayload());

        $response->assertStatus(403)->assertJsonPath('error.code', 'ORG_SUSPENDED');
        Http::assertNothingSent();
    }

    public function test_ip_allowlist_blocks_foreign_ips(): void
    {
        Http::fake();
        $this->org->update(['ip_whitelist' => ['203.0.113.7']]);

        $response = $this->withHeaders(['X-Api-Key' => $this->rawKey])
            ->postJson('/v1/kyc/pan/verify', $this->validPayload());

        $response->assertStatus(403)->assertJsonPath('error.code', 'IP_NOT_ALLOWED');
        Http::assertNothingSent();
    }

    // ── Validation (client-side → HTTP 400, §9) ──────────────────────────────

    public function test_invalid_pan_shape_is_rejected_with_400_envelope(): void
    {
        Http::fake();
        $payload = $this->validPayload();
        $payload['pan'] = '1234567890';

        $response = $this->withHeaders(['X-Api-Key' => $this->rawKey])
            ->postJson('/v1/kyc/pan/verify', $payload);

        $response->assertStatus(400)
            ->assertJsonPath('success', false)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR')
            ->assertJsonPath('meta.provider', 'allsandbox');
        Http::assertNothingSent();
    }

    // ── Happy path ────────────────────────────────────────────────────────────

    public function test_successful_verification_charges_wallet_and_normalises_response(): void
    {
        $this->fakeValidUpstream();

        $response = $this->withHeaders(['X-Api-Key' => $this->rawKey])
            ->postJson('/v1/kyc/pan/verify', $this->validPayload());

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.pan', 'GUCPS1726M')
            ->assertJsonPath('data.status', 'valid')
            ->assertJsonPath('data.aadhaar_seeding_status', 'linked')
            ->assertJsonPath('meta.provider', 'allsandbox')
            ->assertJsonPath('meta.api_version', 'v1');
        $this->assertArrayNotHasKey('@entity', $response->json('data'));

        // Wallet: charged base price ₹5.00 exactly once.
        $wallet = Wallet::where('organisation_id', $this->org->id)->first();
        $this->assertEqualsWithDelta(495.0, (float) $wallet->balance, 0.001);

        $transaction = Transaction::where('organisation_id', $this->org->id)->latest('id')->first();
        $this->assertSame('success', $transaction->status->value);
        $this->assertTrue($transaction->billable);
        $this->assertNotNull($transaction->wallet_debit_id);
        $this->assertNull($transaction->refund_status);
        $this->assertSame($response->json('request_id'), $transaction->public_request_id);
        $this->assertNotEmpty($transaction->response_snapshot);

        // Redaction layer: api_logs never store the raw PAN (request nor response).
        $log = ApiLog::where('organisation_id', $this->org->id)->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertStringNotContainsString('GUCPS1726M', json_encode($log->request_body));
        $this->assertStringNotContainsString('GUCPS1726M', json_encode($log->response_body));
        $this->assertSame('XXXXXX726M', $log->request_body['pan']);
        $this->assertSame('XXXXXX726M', $log->response_body['data']['pan']);
        $this->assertStringNotContainsString('Ashutosh', json_encode($log->request_body));
        $this->assertStringNotContainsString('key_live_', json_encode($log->request_body));

        Http::assertSent(function ($request) {
            $body = $request->data();

            return str_contains($request->url(), '127.0.0.1:8100/kyc/pan/verify')
                && $body['consent'] === 'Y'
                && $body['@entity'] === 'in.co.sandbox.kyc.pan_verification.request'
                && $request->hasHeader('x-api-version', '1.0.0')
                && $request->hasHeader('x-api-key');
        });
    }

    // ── Business rejection (never billed by default, HTTP 200) ───────────────

    public function test_business_rejection_returns_200_success_false_and_refunds(): void
    {
        Http::fake([
            '*' => Http::response([
                'code' => 200,
                'timestamp' => '2026-12-07T12:00:00.000Z',
                'transaction_id' => 'x',
                'data' => [
                    'pan' => 'ZZZZZ1111Z',
                    'status' => 'invalid',
                    'status_code' => 'I',
                    'status_description' => 'PAN not found or details mismatch',
                    'remarks' => 'Name mismatch',
                    'name_as_per_pan_match' => false,
                    'date_of_birth_match' => false,
                    'aadhaar_seeding_status' => 'not_checked',
                ],
            ], 200),
        ]);
        $payload = $this->validPayload();
        $payload['pan'] = 'ZZZZZ1111Z';

        $response = $this->withHeaders(['X-Api-Key' => $this->rawKey])
            ->postJson('/v1/kyc/pan/verify', $payload);

        $response->assertStatus(200)
            ->assertJsonPath('success', false)
            ->assertJsonPath('error.code', 'BUSINESS_REJECTION')
            ->assertJsonPath('error.message', 'PAN not found or details mismatch')
            ->assertJsonPath('data.status', 'invalid');

        // Not billable (is_billable_on_failure = false) → money returned.
        $wallet = Wallet::where('organisation_id', $this->org->id)->first();
        $this->assertEqualsWithDelta($this->startingBalance, (float) $wallet->balance, 0.001);

        $transaction = Transaction::where('organisation_id', $this->org->id)->latest('id')->first();
        $this->assertSame('business_rejection', $transaction->status->value);
        $this->assertFalse($transaction->billable);
        $this->assertSame('auto_refunded', $transaction->refund_status);

        // Exactly one provider attempt — no failover after a business outcome.
        Http::assertSentCount(1);
    }

    // ── Insufficient balance ──────────────────────────────────────────────────

    public function test_insufficient_balance_returns_402_without_calling_provider(): void
    {
        Http::fake();
        Wallet::where('organisation_id', $this->org->id)->update(['balance' => 1.0]);

        $response = $this->withHeaders(['X-Api-Key' => $this->rawKey])
            ->postJson('/v1/kyc/pan/verify', $this->validPayload());

        $response->assertStatus(402)->assertJsonPath('error.code', 'INSUFFICIENT_BALANCE');
        Http::assertNothingSent();
        $this->assertSame(0, Transaction::where('organisation_id', $this->org->id)->count());
    }

    // ── Provider outage → failover → refund ──────────────────────────────────

    public function test_all_providers_down_returns_502_and_refunds(): void
    {
        Http::fake(['*' => Http::response(['error' => 'boom'], 500)]);

        $response = $this->withHeaders(['X-Api-Key' => $this->rawKey])
            ->postJson('/v1/kyc/pan/verify', $this->validPayload());

        $response->assertStatus(502)->assertJsonPath('error.code', 'PROVIDER_ERROR');

        $wallet = Wallet::where('organisation_id', $this->org->id)->first();
        $this->assertEqualsWithDelta($this->startingBalance, (float) $wallet->balance, 0.001);

        $transaction = Transaction::where('organisation_id', $this->org->id)->latest('id')->first();
        $this->assertSame('provider_error', $transaction->status->value);
        $this->assertFalse($transaction->billable);
        $this->assertSame('auto_refunded', $transaction->refund_status);
        // Chain: sandboxco primary + max_retries=2 failovers.
        $this->assertSame(2, (int) $transaction->failover_count);
        $this->assertCount(3, $transaction->attempts);

        Http::assertSentCount(3);
    }

    public function test_failover_to_next_provider_on_technical_failure(): void
    {
        $validBody = [
            'code' => 200,
            'data' => ['pan' => 'GUCPS1726M', 'status' => 'valid', 'status_code' => 'E',
                'status_description' => 'ok', 'name_as_per_pan_match' => true,
                'date_of_birth_match' => true, 'aadhaar_seeding_status' => 'linked'],
        ];
        Http::fake([
            'http://127.0.0.1:8100/*' => Http::response(['error' => 'upstream down'], 503),
            '*' => Http::response($validBody, 200),
        ]);

        $response = $this->withHeaders(['X-Api-Key' => $this->rawKey])
            ->postJson('/v1/kyc/pan/verify', $this->validPayload());

        $response->assertStatus(200)->assertJsonPath('success', true);

        $transaction = Transaction::where('organisation_id', $this->org->id)->latest('id')->first();
        $this->assertSame(1, (int) $transaction->failover_count);
        $this->assertSame('vericheck', Provider::find($transaction->provider_id)->code);

        $wallet = Wallet::where('organisation_id', $this->org->id)->first();
        $this->assertEqualsWithDelta(495.0, (float) $wallet->balance, 0.001);
    }

    // ── Idempotency (PRD §9) ─────────────────────────────────────────────────

    public function test_same_idempotency_key_charges_once_and_replays_result(): void
    {
        $this->fakeValidUpstream();

        $first = $this->withHeaders(['X-Api-Key' => $this->rawKey, 'Idempotency-Key' => 'client-abc-123'])
            ->postJson('/v1/kyc/pan/verify', $this->validPayload());
        $second = $this->withHeaders(['X-Api-Key' => $this->rawKey, 'Idempotency-Key' => 'client-abc-123'])
            ->postJson('/v1/kyc/pan/verify', $this->validPayload());

        $first->assertStatus(200)->assertJsonPath('success', true);
        $second->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertHeader('X-Idempotent-Replay', 'true');
        $this->assertSame($first->json('request_id'), $second->json('request_id'));

        // One charge, one upstream call, one transaction row.
        $wallet = Wallet::where('organisation_id', $this->org->id)->first();
        $this->assertEqualsWithDelta(495.0, (float) $wallet->balance, 0.001);
        Http::assertSentCount(1);
        $this->assertSame(1, Transaction::where('organisation_id', $this->org->id)->count());
        $this->assertSame(1, Transaction::where('idempotency_key', 'client-abc-123')->count());
    }

    // ── Rate limiting (per org / per key, §7.7 lever) ────────────────────────

    public function test_rate_limit_returns_429_with_retry_after(): void
    {
        $this->fakeValidUpstream();
        $this->org->update(['rate_limit_per_min' => 2]);

        $this->withHeaders(['X-Api-Key' => $this->rawKey])
            ->postJson('/v1/kyc/pan/verify', $this->validPayload())->assertStatus(200);
        $this->withHeaders(['X-Api-Key' => $this->rawKey])
            ->postJson('/v1/kyc/pan/verify', $this->validPayload())->assertStatus(200);
        $third = $this->withHeaders(['X-Api-Key' => $this->rawKey])
            ->postJson('/v1/kyc/pan/verify', $this->validPayload());

        $third->assertStatus(429)
            ->assertJsonPath('error.code', 'RATE_LIMITED')
            ->assertHeader('Retry-After');
        // Rejected before any wallet movement.
        $wallet = Wallet::where('organisation_id', $this->org->id)->first();
        $this->assertEqualsWithDelta(490.0, (float) $wallet->balance, 0.001);
    }

    // ── Category permission ───────────────────────────────────────────────────

    public function test_category_not_in_allowed_list_returns_403(): void
    {
        Http::fake();
        $service = ApiService::where('slug', 'pan-verify')->firstOrFail();
        $this->org->update(['allowed_categories' => [$service->category_id + 999]]);

        $response = $this->withHeaders(['X-Api-Key' => $this->rawKey])
            ->postJson('/v1/kyc/pan/verify', $this->validPayload());

        $response->assertStatus(403)->assertJsonPath('error.code', 'PERMISSION');
        Http::assertNothingSent();
    }
}

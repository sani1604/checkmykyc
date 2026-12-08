<?php

namespace App\Http\Middleware;

use App\Models\ApiKey;
use App\Services\ApiKey\ApiKeyService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Customer API authentication (PRD §9): accepts Authorization: Bearer cyk_…
 * or X-Api-Key: cyk_…, validates revocation/expiry, organisation status and
 * IP allowlists (per key and per organisation).
 */
class AuthenticateApiKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $raw = $this->extract($request);

        if ($raw === null) {
            return $this->fail(401, 'UNAUTHORIZED', 'Missing API key. Send Authorization: Bearer cyk_test_… or X-Api-Key: cyk_test_….');
        }

        $key = app(ApiKeyService::class)->findByRaw($raw);
        if ($key === null) {
            return $this->fail(401, 'UNAUTHORIZED', 'Invalid API key.');
        }
        if ($key->isRevoked()) {
            return $this->fail(401, 'API_KEY_REVOKED', 'This API key has been revoked.');
        }
        if ($key->expires_at !== null && $key->expires_at->isPast()) {
            return $this->fail(401, 'API_KEY_EXPIRED', 'This API key has expired.');
        }

        $organisation = $key->organisation()->first();
        if ($organisation === null) {
            return $this->fail(401, 'UNAUTHORIZED', 'Invalid API key.');
        }
        if ($organisation->status !== 'active') {
            return $this->fail(403, 'ORG_SUSPENDED', 'This organisation account is suspended. Please contact support@checkyourkyc.in.');
        }

        $ip = $request->ip() ?? '';
        $allowlist = array_merge($key->ip_whitelist ?? [], $organisation->ip_whitelist ?? []);
        if (! $this->ipAllowed($ip, $allowlist)) {
            return $this->fail(403, 'IP_NOT_ALLOWED', 'This IP address is not allowed to use this API key.');
        }

        // last_used_at: throttled to one write per 30s per key.
        if ($key->last_used_at === null || $key->last_used_at->lt(now()->subSeconds(30))) {
            ApiKey::whereKey($key->id)->update(['last_used_at' => now()]);
        }

        $request->attributes->set('gateway_key', $key);
        $request->attributes->set('gateway_org', $organisation);

        return $next($request);
    }

    private function extract(Request $request): ?string
    {
        $bearer = $request->bearerToken();
        if ($bearer !== null && trim($bearer) !== '') {
            return trim($bearer);
        }

        $header = $request->header('X-Api-Key');

        return ($header !== null && trim($header) !== '') ? trim($header) : null;
    }

    /**
     * @param  array<int, mixed>  $entries
     */
    private function ipAllowed(string $ip, array $entries): bool
    {
        $entries = array_values(array_filter($entries, fn ($e) => is_string($e) && trim($e) !== ''));
        if ($entries === []) {
            return true; // no restriction
        }
        if ($ip === '') {
            return false;
        }

        foreach ($entries as $entry) {
            $entry = trim($entry);
            if ($entry === $ip) {
                return true;
            }
            if (str_contains($entry, '/') && $this->cidrMatch($ip, $entry)) {
                return true;
            }
        }

        return false;
    }

    private function cidrMatch(string $ip, string $cidr): bool
    {
        [$subnet, $bits] = explode('/', $cidr, 2);
        $bits = (int) $bits;
        $ipBinary = @inet_pton($ip);
        $subnetBinary = @inet_pton($subnet);

        if ($ipBinary === false || $subnetBinary === false || strlen($ipBinary) !== strlen($subnetBinary)) {
            return false;
        }
        if ($bits < 0 || $bits > strlen($ipBinary) * 8) {
            return false;
        }

        $fullBytes = intdiv($bits, 8);
        $remainder = $bits % 8;

        if ($fullBytes > 0 && substr($ipBinary, 0, $fullBytes) !== substr($subnetBinary, 0, $fullBytes)) {
            return false;
        }
        if ($remainder === 0) {
            return true;
        }

        $mask = chr((0xFF << (8 - $remainder)) & 0xFF);

        return (ord($ipBinary[$fullBytes]) & ord($mask)) === (ord($subnetBinary[$fullBytes]) & ord($mask));
    }

    /**
     * @return Response
     */
    private function fail(int $status, string $code, string $message): Response
    {
        return response()->json([
            'success' => false,
            'request_id' => 'as_req_'.Str::uuid()->toString(),
            'error' => ['code' => $code, 'message' => $message],
            'meta' => ['provider' => 'allsandbox', 'api_version' => 'v1'],
        ], $status);
    }
}

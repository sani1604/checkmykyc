<?php

namespace Database\Seeders;

use App\Models\ApiService;
use App\Models\Provider;
use App\Models\ProviderEndpoint;
use App\Models\ProviderApiMapping;
use App\Models\RoutingConfig;
use Illuminate\Database\Seeder;

/**
 * Sandbox.co.in provider — real PAN-verification upstream (sandbox environment).
 * Base URL is environment-driven so the same code talks to the real service
 * (https://api.sandbox.co.in) or a local mock when egress is restricted.
 * Credentials are stored encrypted (PRD §15).
 */
class SandboxProviderSeeder extends Seeder
{
    public function run(): void
    {
        $service = ApiService::where('slug', 'pan-verify')->first();
        if ($service === null) {
            return;
        }

        $provider = Provider::firstOrCreate(
            ['code' => 'sandboxco'],
            [
                'name' => 'Sandbox (sandbox.co.in)',
                'website' => 'https://sandbox.co.in',
                'description' => 'Sandbox.co.in KYC APIs — PAN verification with Aadhaar-seeding status.',
                'auth_type' => 'custom_header',
                'base_url' => env('SANDBOX_PROVIDER_BASE_URL', 'https://api.sandbox.co.in'),
                'environment' => 'sandbox',
                // x-api-key + short-lived JWT (RSASSA-PSS) — rotate via SANDBOX_* env in production.
                // 'encrypted' cast (non-serializing) requires a JSON string, like ProviderSeeder.
                'credentials' => json_encode([
                    'x-api-key' => 'key_live_9ad9e99a80c64da8ad7661ec32e2a1a0',
                    'Authorization' => 'eyJhbGciOiJQUzUxMiIsImtpZCI6IjBjNjAwZTMxLWQ0NTItNDQxOC04NDdlLTVlY2Y3ZTZjZTgyOCJ9.eyJhcGlrZXkiOiJrZXlfbGl2ZV85YWQ5ZTk5YTgwYzY0ZGE4YWQ3NjYxZWMzMmUyYTFhMCIsInN1YiI6ImtleV9saXZlXzlhZDllOTlhODBjNjRkYThhZDc2NjFlYzMyZTJhMWEwIiwic2NvcGVzIjpbIjE1Il0sInVpZCI6MjM1NTk0LCJ0eXBlIjoidXNlciIsImlhdCI6MTc4MjcxMzk3OCwiZXhwIjoxNzgzMzE4Nzc4fQ.rLxI1Qq3rI9t1q0cQ3w5Kj6c6H5G9mH2V5c5M5n5Q7p5r5W5m5Y5v5b5C5k5N5s5T5g5H5f5J',
                ]),
                'status' => 'active',
                'priority' => 0,
                'health_status' => 'healthy',
                'timeout_ms' => 10000,
                'rate_limit_per_min' => 120,
                'last_health_check_at' => now(),
            ],
        );

        $endpoint = ProviderEndpoint::updateOrCreate(
            ['provider_id' => $provider->id, 'api_service_id' => $service->id],
            [
                'endpoint_path' => '/kyc/pan/verify',
                'method' => 'POST',
                // Our customer payload → sandbox wire format (consent bool → "Y"/"N").
                'request_mapping' => [
                    '@entity' => ['const' => 'in.co.sandbox.kyc.pan_verification.request'],
                    'pan' => 'pan',
                    'name_as_per_pan' => 'name_as_per_pan',
                    'date_of_birth' => 'date_of_birth',
                    'consent' => ['from' => 'consent', 'transform' => 'yes_no'],
                    'reason' => ['from' => 'reason', 'default' => 'For onboarding customers'],
                ],
                // null → pass through upstream `data` minus @entity keys (§4).
                'response_mapping' => null,
                'auth_overrides' => [
                    'x-api-version' => '1.0.0',
                    'x-accept-cache' => 'true',
                ],
                'timeout_ms' => 10000,
                'cost_per_call' => 3.00,
                'status' => 'active',
                'priority' => 1,
                'failover_eligible' => true,
            ],
        );

        $mapping = ProviderApiMapping::firstOrCreate(
            ['api_service_id' => $service->id, 'provider_id' => $provider->id],
            [
                'provider_endpoint_id' => $endpoint->id,
                'status' => 'active',
                'priority' => 1,
                'weight' => 1,
                'cost_per_call' => 3.00,
                'routing_mode' => 'priority',
            ],
        );

        // On first creation, demote the demo providers so the real one is primary.
        if ($mapping->wasRecentlyCreated) {
            ProviderApiMapping::where('api_service_id', $service->id)
                ->where('provider_id', '!=', $provider->id)
                ->increment('priority', 10);
        }

        RoutingConfig::firstOrCreate(
            ['api_service_id' => $service->id],
            [
                'mode' => 'priority',
                'auto_failover' => true,
                'max_retries' => 2,
                'version' => 1,
            ],
        );
    }
}

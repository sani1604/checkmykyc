<?php

namespace Database\Seeders;

use App\Models\ApiService;
use App\Models\Provider;
use App\Models\ProviderEndpoint;
use App\Models\ProviderApiMapping;
use App\Models\RoutingConfig;
use Illuminate\Database\Seeder;

class ProviderSeeder extends Seeder
{
    public function run(): void
    {
        $providers = [
            ['VeriCheck API', 'vericheck', 'https://sandbox.vericheck.example.in', 1, 'Primary provider — fastest PAN responses.'],
            ['TrustBridge', 'trustbridge', 'https://api.trustbridge.example.in', 2, 'Secondary provider — strong business verification coverage.'],
            ['KYCGrid', 'kycgrid', 'https://sandbox.kycgrid.example.in', 3, 'Tertiary provider — used for failover.'],
        ];

        $models = [];
        foreach ($providers as [$name, $code, $baseUrl, $priority, $description]) {
            $models[$code] = Provider::firstOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'website' => 'https://'.$code.'.example.in',
                    'description' => $description,
                    'auth_type' => 'api_key',
                    'base_url' => $baseUrl,
                    'environment' => 'sandbox',
                    'credentials' => json_encode(['api_key' => 'demo_'.$code.'_key_'.str_repeat('x', 16)]),
                    'status' => 'active',
                    'priority' => $priority,
                    'health_status' => 'healthy',
                    'timeout_ms' => 8000,
                    'rate_limit_per_min' => 120,
                    'last_health_check_at' => now(),
                ],
            );
        }

        // Map PAN + GSTIN verification across the three providers with priorities 1/2/3 (PRD Module 3).
        foreach (['pan-verify', 'gstin-verify'] as $serviceSlug) {
            $service = ApiService::where('slug', $serviceSlug)->first();
            if ($service === null) {
                continue;
            }

            $priority = 1;
            foreach ($models as $code => $provider) {
                $endpoint = ProviderEndpoint::firstOrCreate(
                    ['provider_id' => $provider->id, 'api_service_id' => $service->id],
                    [
                        'endpoint_path' => '/api/v1/'.$serviceSlug,
                        'method' => 'POST',
                        'request_mapping' => ['pan' => 'pan_number', 'consent' => 'consent'],
                        'response_mapping' => ['status' => 'result.status', 'name' => 'result.name_on_card'],
                        'cost_per_call' => 2.50 + $priority,
                        'status' => 'active',
                        'priority' => $priority,
                        'failover_eligible' => $priority > 1,
                    ],
                );

                ProviderApiMapping::firstOrCreate(
                    ['api_service_id' => $service->id, 'provider_id' => $provider->id],
                    [
                        'provider_endpoint_id' => $endpoint->id,
                        'status' => 'active',
                        'priority' => $priority,
                        'weight' => 1,
                        'cost_per_call' => $endpoint->cost_per_call,
                        'routing_mode' => 'priority',
                    ],
                );

                $priority++;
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
}

<?php

namespace Database\Seeders;

use App\Enums\ApiKeyType;
use App\Enums\TransactionStatus;
use App\Enums\WalletTransactionType;
use App\Models\ApiKey;
use App\Models\ApiService;
use App\Models\Organisation;
use App\Models\Transaction;
use App\Models\User;
use App\Services\ApiKey\ApiKeyService;
use App\Services\Wallet\WalletService;
use Illuminate\Database\Seeder;

/**
 * Developer test account: a fully onboarded sandbox organisation with a
 * trial wallet and a ready-to-use TEST API key (raw key printed once).
 */
class DeveloperTestSeeder extends Seeder
{
    public function run(): void
    {
        $organisation = Organisation::firstOrCreate(
            ['email' => 'developer@checkyourkyc.in'],
            [
                'name' => 'Acme Dev Labs',
                'contact_name' => 'Dev Tester',
                'mobile' => '+91 98765 43210',
                'business_type' => 'Private Limited',
                'verification_status' => 'verified',
                'status' => 'active',
                'rate_limit_per_min' => 120,
                'low_balance_threshold' => 100,
            ],
        );

        $user = User::firstOrCreate(
            ['email' => 'developer@checkyourkyc.in'],
            [
                'organisation_id' => $organisation->id,
                'name' => 'Dev Tester',
                'mobile' => '+91 98765 43210',
                'role' => 'customer',
                'status' => 'active',
                'password' => 'Password@123',
                'email_verified_at' => now(),
            ],
        );
        $user->assignRole('customer');
        $user->assignRole('customer_developer');

        $wallets = app(WalletService::class);
        $wallets->ensureFor($organisation);
        if ((float) $organisation->wallet?->balance <= 0) {
            $wallets->credit(
                $organisation,
                500.00,
                WalletTransactionType::Credit,
                [
                    'note' => 'Trial credit: ₹500 / 100 checks / 30 days',
                    'idempotency_key' => 'trial-credit-'.$organisation->id,
                ],
            );
        }

        // One ready-to-use TEST API key for developer feature testing.
        $existing = ApiKey::where('organisation_id', $organisation->id)
            ->where('type', ApiKeyType::Test)
            ->whereNull('revoked_at')
            ->first();

        $rawKey = null;
        if ($existing === null) {
            $issued = app(ApiKeyService::class)->issue(
                $organisation,
                ApiKeyType::Test,
                'Sandbox testing',
            );
            $rawKey = $issued['raw'];
        }

        // A few sample transactions so analytics/history screens have data.
        $pan = ApiService::where('slug', 'pan-verify')->first();
        if ($pan !== null && ! Transaction::where('organisation_id', $organisation->id)->exists()) {
            $samples = [
                [TransactionStatus::Success, true, 5.00, 2.50, 180],
                [TransactionStatus::Success, true, 5.00, 2.70, 155],
                [TransactionStatus::BusinessRejection, true, 5.00, 2.50, 210],
                [TransactionStatus::ValidationFailed, false, 0.00, 0.00, 12],
                [TransactionStatus::Success, true, 8.00, 4.10, 240],
            ];

            foreach ($samples as [$status, $billable, $price, $cost, $latency]) {
                Transaction::create([
                    'organisation_id' => $organisation->id,
                    'api_key_id' => $existing?->id,
                    'api_service_id' => $pan->id,
                    'status' => $status,
                    'billable' => $billable,
                    'provider_cost' => $cost,
                    'customer_price' => $price,
                    'tax_amount' => 0,
                    'margin' => round($price - $cost, 4),
                    'pricing_snapshot' => ['mode' => 'fixed_price', 'base_price' => $price],
                    'latency_ms' => $latency,
                    'provider_latency_ms' => $latency - 15,
                    'failover_count' => 0,
                    'created_at' => now()->subMinutes(rand(5, 600)),
                ]);
            }
        }

        $this->command?->newLine();
        $this->command?->info('──────────────────────────────────────────────────────────');
        $this->command?->info('  DEVELOPER TEST ACCOUNT');
        $this->command?->info('──────────────────────────────────────────────────────────');
        $this->command?->info('  Dashboard : '.$organisation->name);
        $this->command?->info('  Email     : developer@checkyourkyc.in');
        $this->command?->info('  Password  : Password@123');
        $this->command?->info('  Roles     : customer, customer_developer');
        $this->command?->info('  Wallet    : ₹500 trial (100 checks / 30 days)');
        if ($rawKey !== null) {
            $this->command?->info('  TEST key  : '.$rawKey);
        } else {
            $this->command?->info('  TEST key  : (already exists)');
        }
        $this->command?->info('  Admin     : admin@checkyourkyc.in / Admin@123!');
        $this->command?->info('──────────────────────────────────────────────────────────');
        $this->command?->newLine();
    }
}

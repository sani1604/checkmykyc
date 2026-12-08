<?php

namespace Tests\Feature;

use App\Enums\WalletTransactionType;
use App\Models\ApiService;
use App\Models\Organisation;
use App\Models\PricingRule;
use App\Models\Provider;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use App\Services\ApiKey\ApiKeyService;
use Database\Seeders\CatalogueSeeder;
use Database\Seeders\ProviderSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SandboxProviderSeeder;
use Database\Seeders\SuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\RefreshesDatabaseSafely;
use Tests\TestCase;

/**
 * PRD §7 admin console screens + §14.11 RBAC gates.
 */
class AdminConsoleTest extends TestCase
{
    use RefreshesDatabaseSafely;

    protected function setUp(): void
    {
        parent::setUp();
        $this->refreshDatabaseSafely();

        (new RoleSeeder())->run();
        (new SuperAdminSeeder())->run();
        (new CatalogueSeeder())->run();
        (new ProviderSeeder())->run();
        (new SandboxProviderSeeder())->run();
    }

    private function admin(): User
    {
        return User::where('email', 'admin@checkyourkyc.in')->firstOrFail();
    }

    public function test_super_admin_sees_every_admin_screen(): void
    {
        $pages = [
            '/admin' => 'Admin',
            '/admin/providers' => 'Providers',
            '/admin/catalogue' => 'API Catalogue',
            '/admin/mappings' => 'Provider Mapping',
            '/admin/routing' => 'API Routing',
            '/admin/pricing' => 'Pricing',
            '/admin/customers' => 'Customers',
            '/admin/api-keys' => 'API Keys',
            '/admin/wallets' => 'Wallet Management',
            '/admin/transactions' => 'Transactions',
            '/admin/logs' => 'API Logs',
            '/admin/analytics' => 'Analytics',
            '/admin/notifications' => 'Notifications',
            '/admin/team' => 'Staff accounts',
            '/admin/settings' => 'System Settings',
        ];

        $this->actingAs($this->admin());
        foreach ($pages as $path => $needle) {
            $this->get($path)->assertOk()->assertSee($needle, false);
        }
    }

    public function test_customer_is_forbidden_from_admin_console(): void
    {
        $org = Organisation::create([
            'name' => 'Cust Org', 'legal_name' => 'Cust Org', 'status' => 'active',
        ]);
        $user = User::create([
            'organisation_id' => $org->id,
            'name' => 'Cust', 'email' => 'cust'.uniqid().'@x.com',
            'role' => 'owner', 'status' => 'active',
            'password' => bcrypt('Password@123'), 'email_verified_at' => now(),
        ]);
        $user->syncRoles(['customer']);

        $this->actingAs($user);
        foreach (['/admin', '/admin/providers', '/admin/pricing', '/admin/wallets', '/admin/team'] as $path) {
            $this->get($path)->assertForbidden();
        }
    }

    public function test_operations_manager_cannot_see_pricing_but_sees_providers(): void
    {
        $ops = User::create([
            'organisation_id' => null,
            'name' => 'Ops Manager', 'email' => 'ops'.uniqid().'@x.com',
            'role' => 'operations_manager', 'status' => 'active',
            'password' => bcrypt('Password@123'), 'email_verified_at' => now(),
        ]);
        $ops->syncRoles(['operations_manager']);

        $this->actingAs($ops);
        $this->get('/admin/providers')->assertOk();
        $this->get('/admin/mappings')->assertOk();
        $this->get('/admin/logs')->assertOk();
        $this->get('/admin/pricing')->assertForbidden();   // §14.11: no pricing
        $this->get('/admin/wallets')->assertForbidden();   // no wallet adjustments
        $this->get('/admin/team')->assertForbidden();      // no team admin
        $this->get('/admin/settings')->assertForbidden();
    }

    public function test_finance_manager_sees_pricing_but_not_routing(): void
    {
        $finance = User::create([
            'organisation_id' => null,
            'name' => 'Finance', 'email' => 'finance'.uniqid().'@x.com',
            'role' => 'finance_manager', 'status' => 'active',
            'password' => bcrypt('Password@123'), 'email_verified_at' => now(),
        ]);
        $finance->syncRoles(['finance_manager']);

        $this->actingAs($finance);
        $this->get('/admin/pricing')->assertOk();
        $this->get('/admin/wallets')->assertOk();
        $this->get('/admin/transactions')->assertOk();
        $this->get('/admin/routing')->assertForbidden();   // §2C: cannot change routing
        $this->get('/admin/providers')->assertForbidden();
        $this->get('/admin/mappings')->assertForbidden();
    }

    public function test_admin_wallet_adjustment_is_audited(): void
    {
        $org = Organisation::create(['name' => 'Adjust Org', 'legal_name' => 'Adjust Org', 'status' => 'active']);
        Wallet::create(['organisation_id' => $org->id, 'balance' => 100.0, 'currency' => 'INR']);

        $this->actingAs($this->admin());
        $this->post("/admin/wallets/{$org->id}/adjust", [
            'direction' => 'credit',
            'amount' => 750,
            'note' => 'Goodwill credit for SLA incident',
        ])->assertRedirect()->assertSessionHas('status');

        $this->assertEqualsWithDelta(850.0, (float) $org->wallet()->first()->balance, 0.001);
        $this->assertDatabaseHas('audit_logs', ['action' => 'wallet.credit']);
    }

    public function test_admin_refund_credits_wallet_and_is_audited(): void
    {
        $org = Organisation::create(['name' => 'Refund Org', 'legal_name' => 'Refund Org', 'status' => 'active']);
        Wallet::create(['organisation_id' => $org->id, 'balance' => 0.0, 'currency' => 'INR']);
        $service = ApiService::where('slug', 'pan-verify')->firstOrFail();

        $tx = Transaction::create([
            'public_request_id' => 'as_req_'.uniqid(),
            'organisation_id' => $org->id,
            'api_service_id' => $service->id,
            'status' => \App\Enums\TransactionStatus::Success,
            'billable' => true,
            'customer_price' => 5.0,
            'provider_cost' => 3.0,
            'margin' => 2.0,
            'created_at' => now(),
        ]);

        $this->actingAs($this->admin());
        $this->post("/admin/transactions/{$tx->id}/refund", [
            'reason' => 'Customer disputed the result',
        ])->assertRedirect()->assertSessionHas('status');

        $tx->refresh();
        $this->assertSame('processed', $tx->refund_status);
        $this->assertSame('refunded', $tx->status->value);
        $this->assertEqualsWithDelta(5.0, (float) $org->wallet()->first()->balance, 0.001);
        $this->assertDatabaseHas('audit_logs', ['action' => 'transaction.refunded']);
    }

    public function test_pricing_rule_create_and_delete_with_audit(): void
    {
        $service = ApiService::where('slug', 'pan-verify')->firstOrFail();

        $this->actingAs($this->admin());
        $this->post('/admin/pricing', [
            'scope' => 'api',
            'api_service_id' => $service->id,
            'mode' => 'percent_markup',
            'value' => 20,
            'priority' => 5,
        ])->assertRedirect()->assertSessionHas('status');

        $rule = PricingRule::where('api_service_id', $service->id)->first();
        $this->assertNotNull($rule);
        $this->assertDatabaseHas('audit_logs', ['action' => 'pricing.created']);

        $this->delete("/admin/pricing/{$rule->id}")->assertRedirect();
        $this->assertNull($rule->fresh());
        $this->assertDatabaseHas('audit_logs', ['action' => 'pricing.deleted']);
    }

    public function test_pricing_preview_calculates_ladder_price(): void
    {
        $service = ApiService::where('slug', 'pan-verify')->firstOrFail();

        $this->actingAs($this->admin());
        $this->post('/admin/pricing', [
            'scope' => 'api',
            'api_service_id' => $service->id,
            'mode' => 'fixed_price',
            'value' => 7.5,
            'priority' => 1,
        ]);

        $response = $this->postJson('/admin/pricing/preview', [
            'api_service_id' => $service->id,
        ]);
        $response->assertOk()->assertJsonPath('price', 7.5);
    }

    public function test_provider_test_connectivity_and_credential_vault_are_audited(): void
    {
        \Illuminate\Support\Facades\Http::fake(['*' => \Illuminate\Support\Facades\Http::response('ok', 200)]);
        $provider = Provider::where('code', 'sandboxco')->firstOrFail();

        $this->actingAs($this->admin());
        $this->post("/admin/providers/{$provider->id}/test")->assertRedirect()->assertSessionHas('status');
        $this->assertDatabaseHas('audit_logs', ['action' => 'provider.tested']);

        $this->get("/admin/providers/{$provider->id}/credentials")->assertOk()->assertSee('x-api-key', false);
        $this->assertDatabaseHas('audit_logs', ['action' => 'provider.credentials_viewed']);
    }

    public function test_routing_save_bumps_version_and_audits(): void
    {
        $service = ApiService::where('slug', 'pan-verify')->firstOrFail();
        $config = \App\Models\RoutingConfig::where('api_service_id', $service->id)->firstOrFail();
        $versionBefore = $config->version;

        $this->actingAs($this->admin());
        $this->put("/admin/routing/{$service->id}", [
            'mode' => 'priority',
            'auto_failover' => '1',
            'max_retries' => 3,
        ])->assertRedirect()->assertSessionHas('status');

        $config->refresh();
        $this->assertSame($versionBefore + 1, $config->version);
        $this->assertSame(3, (int) $config->max_retries);
        $this->assertDatabaseHas('audit_logs', ['action' => 'routing.updated']);
    }

    public function test_settings_update_is_audited(): void
    {
        $this->actingAs($this->admin());
        $this->put('/admin/settings', [
            'default_markup_percent' => '15',
            'tax_percent' => '18',
            'low_balance_alert_enabled' => '1',
            'low_balance_email' => 'alerts@checkyourkyc.in',
            'registration_trial_amount' => '500',
            'registration_trial_checks' => '100',
            'registration_trial_days' => '30',
        ])->assertRedirect()->assertSessionHas('status');

        $this->assertDatabaseHas('settings', ['key' => 'default_markup_percent', 'value' => '15']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'settings.updated']);
    }

    public function test_admin_api_key_revoke(): void
    {
        $org = Organisation::create(['name' => 'Key Org', 'legal_name' => 'Key Org', 'status' => 'active']);
        $issued = app(ApiKeyService::class)->issue($org, \App\Enums\ApiKeyType::Test, 'to revoke');

        $this->actingAs($this->admin());
        $this->post("/admin/api-keys/{$issued['key']->id}/revoke")
            ->assertRedirect()->assertSessionHas('status');

        $this->assertNotNull($issued['key']->fresh()->revoked_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'api_key.revoked']);
    }
}

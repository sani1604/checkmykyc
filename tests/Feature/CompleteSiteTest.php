<?php

namespace Tests\Feature;

use App\Enums\ApiKeyType;
use App\Models\ApiService;
use App\Models\Organisation;
use App\Models\User;
use App\Models\Wallet;
use App\Notifications\SupportTicketNotification;
use App\Services\ApiKey\ApiKeyService;
use Database\Seeders\CatalogueSeeder;
use Database\Seeders\ProviderSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SandboxProviderSeeder;
use Database\Seeders\SuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\RefreshesDatabaseSafely;
use Tests\TestCase;

/**
 * PRD §8 (customer dashboard §8.1–8.12), §17 (marketing home/pricing/docs)
 * and the complete signup → login → account journey.
 */
class CompleteSiteTest extends TestCase
{
    use RefreshesDatabaseSafely;

    private User $user;

    private Organisation $org;

    protected function setUp(): void
    {
        parent::setUp();
        $this->refreshDatabaseSafely();

        (new RoleSeeder())->run();
        (new SuperAdminSeeder())->run();
        (new CatalogueSeeder())->run();
        (new ProviderSeeder())->run();
        (new SandboxProviderSeeder())->run();

        $this->org = Organisation::firstOrCreate(
            ['slug' => 'complete-test-org'],
            [
                'name' => 'Complete Test Org',
                'legal_name' => 'Complete Test Org Pvt Ltd',
                'status' => 'active',
                'rate_limit_per_min' => 60,
            ],
        );
        Wallet::firstOrCreate(
            ['organisation_id' => $this->org->id],
            ['balance' => 500.0, 'currency' => 'INR'],
        );

        $this->user = User::create([
            'organisation_id' => $this->org->id,
            'name' => 'Test User',
            'email' => 'complete@example.com',
            'mobile' => '+919812345678',
            'role' => 'owner',
            'status' => 'active',
            'password' => bcrypt('Password@123'),
            'email_verified_at' => now(),
        ]);
        $this->user->syncRoles(['customer']);

        // Playground needs at least one active test key (PRD §8.4).
        app(ApiKeyService::class)->issue($this->org, ApiKeyType::Test, 'playground test key');
    }

    // ── Marketing (PRD §17) ───────────────────────────────────────────────────

    public function test_home_pricing_and_docs_render(): void
    {
        $this->get('/')->assertOk()->assertSee('Verification, simplified')
            ->assertSee('Start your free trial');

        $this->get('/pricing')->assertOk()
            ->assertSee('₹500 trial')
            ->assertSee('PAN Verification', false);

        $this->get('/docs')->assertOk()
            ->assertSee('api.checkyourkyc.in')
            ->assertSee('Idempotency-Key');
    }

    // ── Signup journey ───────────────────────────────────────────────────────

    public function test_signup_creates_org_wallet_and_lands_on_dashboard(): void
    {
        $email = 'newfounder'.uniqid().'@example.com';

        $this->post('/register', [
            'name' => 'New Founder',
            'mobile' => '+919800001111',
            'organisation_name' => 'Founder Labs',
            'business_type' => 'Private Limited',
            'email' => $email,
            'password' => 'Password@123',
            'password_confirmation' => 'Password@123',
            'terms' => '1',
        ])->assertRedirect();

        $user = User::where('email', $email)->firstOrFail();
        $this->actingAs($user)->get('/dashboard')
            ->assertRedirect(route('verification.notice'));

        $user->forceFill(['email_verified_at' => now()])->save();
        $this->actingAs($user)->get('/dashboard')->assertOk();
        $this->assertSame('customer', $user->role);
        $this->assertNotNull($user->organisation_id);

        $org = $user->organisation;
        $this->assertSame('Founder Labs', $org->name);
        $this->assertNotNull($org->wallet);
        $this->assertEqualsWithDelta(500.0, (float) $org->wallet->balance, 0.001);

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $user->id,
            'type' => \App\Notifications\WelcomeNotification::class,
        ]);

        // Login works after signup.
        $this->post('/login', ['email' => $email, 'password' => 'Password@123'])
            ->assertRedirect();
    }

    // ── Customer dashboard pages (§8.1–8.12) ────────────────────────────────

    public function test_all_customer_dashboard_pages_render(): void
    {
        $this->actingAs($this->user);

        $pages = [
            '/dashboard' => 'Overview',
            '/dashboard/catalogue' => 'API Catalogue',
            '/dashboard/docs' => 'API Documentation',
            '/dashboard/playground' => 'API Playground',
            '/dashboard/api-keys' => 'API Keys',
            '/dashboard/wallet' => 'Wallet',
            '/dashboard/transactions' => 'Transactions',
            '/dashboard/analytics' => 'Usage Analytics',
            '/dashboard/webhooks' => 'Webhooks',
            '/dashboard/team' => 'Team Members',
            '/dashboard/notifications' => 'Notifications',
            '/dashboard/support' => 'Support',
            '/dashboard/account' => 'Account Settings',
        ];

        foreach ($pages as $path => $needle) {
            $this->get($path)->assertOk()->assertSee($needle, false);
        }
    }

    public function test_account_settings_saves_profile_and_org_details(): void
    {
        $this->actingAs($this->user);

        $this->put('/dashboard/account', [
            'name' => 'Updated Name',
            'mobile' => '+919899998888',
            'organisation_name' => 'Renamed Org',
            'gstin' => '07AAAAA0000A1Z5',
            'business_type' => 'LLP',
            'website' => 'https://example.com',
            'address' => 'Sector 63, Noida',
        ])->assertRedirect()->assertSessionHas('status');

        $this->user->refresh();
        $this->org->refresh();
        $this->assertSame('Updated Name', $this->user->name);
        $this->assertSame('Renamed Org', $this->org->name);
        $this->assertSame('07AAAAA0000A1Z5', $this->org->gstin);

        $this->assertDatabaseHas('audit_logs', ['action' => 'organisation.updated']);
    }

    public function test_password_change_requires_current_password(): void
    {
        $this->actingAs($this->user);

        $this->put('/dashboard/account', [
            'name' => 'Test User',
            'organisation_name' => 'Complete Test Org',
            'current_password' => 'wrong-password',
            'new_password' => 'NewPass@12345',
            'new_password_confirmation' => 'NewPass@12345',
        ])->assertSessionHasErrors('current_password');

        $this->put('/dashboard/account', [
            'name' => 'Test User',
            'organisation_name' => 'Complete Test Org',
            'current_password' => 'Password@123',
            'new_password' => 'NewPass@12345',
            'new_password_confirmation' => 'NewPass@12345',
        ])->assertSessionHas('status');

        $this->assertTrue(
            \Illuminate\Support\Facades\Hash::check('NewPass@12345', $this->user->fresh()->password),
            'password must be re-hashed after change',
        );
    }

    public function test_wallet_add_funds_credits_through_wallet_service(): void
    {
        $this->actingAs($this->user);

        $this->post('/dashboard/wallet/add-funds', ['amount' => 2500, 'method' => 'upi'])
            ->assertRedirect()->assertSessionHas('status');

        $this->org->wallet->refresh();
        $this->assertEqualsWithDelta(3000.0, (float) $this->org->wallet->balance, 0.001);
        $this->assertDatabaseHas('wallet_transactions', [
            'wallet_id' => $this->org->wallet->id,
            'type' => 'credit',
            'amount' => 2500.0,
        ]);
    }

    public function test_wallet_add_funds_validates_bounds(): void
    {
        $this->actingAs($this->user);

        $this->post('/dashboard/wallet/add-funds', ['amount' => 50, 'method' => 'upi'])
            ->assertSessionHasErrors('amount');
        $this->post('/dashboard/wallet/add-funds', ['amount' => 500, 'method' => 'bitcoin'])
            ->assertSessionHasErrors('method');
    }

    public function test_transactions_csv_export_streams_csv(): void
    {
        $this->actingAs($this->user);

        $response = $this->get('/dashboard/transactions/export');
        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('Request ID', $response->streamedContent());
    }

    public function test_playground_request_form_hides_dummy_apis(): void
    {
        $this->actingAs($this->user);

        // The request form must only offer APIs wired to a real provider —
        // placeholder (example.in) providers are demo data and unreachable.
        $response = $this->get('/dashboard/playground');
        $response->assertOk()->assertSee('pan-verify', false);
        $response->assertDontSee('value="aadhaar-verify"');
        $response->assertDontSee('value="gst-search"');
        $response->assertDontSee('value="ifsc-lookup"');

        // Forcing a dummy slug through the form is rejected.
        $this->post('/dashboard/playground', [
            'service' => 'ifsc-lookup',
            'payload' => '{}',
        ])->assertSessionHasErrors('service');
    }

    public function test_playground_runs_a_live_gateway_call(): void
    {
        $this->actingAs($this->user);

        Http::fake([
            '*' => Http::response([
                'code' => 200,
                'data' => ['pan' => 'GUCPS1726M', 'status' => 'valid', 'status_code' => 'E',
                    'status_description' => 'ok', 'name_as_per_pan_match' => true,
                    'date_of_birth_match' => true, 'aadhaar_seeding_status' => 'linked'],
            ], 200),
        ]);

        $this->post('/dashboard/playground', [
            'service' => 'pan-verify',
            'payload' => json_encode([
                'pan' => 'GUCPS1726M',
                'name_as_per_pan' => 'Ashutosh Singh',
                'date_of_birth' => '30/12/1995',
                'consent' => true,
            ]),
        ])->assertOk()->assertSee('request_id');

        // Charged exactly once via the gateway.
        $this->org->wallet->refresh();
        $this->assertEqualsWithDelta(495.0, (float) $this->org->wallet->balance, 0.001);
    }

    public function test_webhook_lifecycle(): void
    {
        $this->actingAs($this->user);

        $this->post('/dashboard/webhooks', [
            'url' => 'https://example.com/hooks',
            'events' => ['transaction.success'],
        ])->assertRedirect()->assertSessionHas('status');

        $hook = $this->org->webhooks()->first();
        $this->assertNotNull($hook);
        $this->assertSame('https://example.com/hooks', $hook->url);

        $this->put('/dashboard/webhooks/'.$hook->id, [
            'events' => ['transaction.success', 'wallet.low_balance'],
            'status' => 'paused',
        ])->assertRedirect();

        $this->assertSame('paused', $hook->fresh()->status);
        $this->assertCount(2, $hook->fresh()->events);

        $this->delete('/dashboard/webhooks/'.$hook->id)->assertRedirect();
        $this->assertNull($hook->fresh());
    }

    public function test_team_invite_creates_member_and_notifies(): void
    {
        $this->actingAs($this->user);

        $email = 'invitee'.uniqid().'@example.com';

        $this->post('/dashboard/team', [
            'name' => 'Invitee One',
            'email' => $email,
            'role' => 'developer',
        ])->assertRedirect()->assertSessionHas('status');

        $member = User::where('email', $email)->firstOrFail();
        $this->assertSame('developer', $member->role);
        $this->assertSame($this->org->id, $member->organisation_id);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $member->id,
            'type' => \App\Notifications\TeamInviteNotification::class,
        ]);

        // Viewer cannot promote someone to owner (only owners can).
        $viewer = User::create([
            'organisation_id' => $this->org->id,
            'name' => 'Viewer',
            'email' => 'viewer'.uniqid().'@example.com',
            'role' => 'viewer',
            'status' => 'active',
            'password' => bcrypt('Password@123'),
            'email_verified_at' => now(),
        ]);
        $viewer->syncRoles(['customer']);

        $this->actingAs($viewer)
            ->post('/dashboard/team', [
                'name' => 'Sneaky',
                'email' => 'sneaky'.uniqid().'@example.com',
                'role' => 'owner',
            ])->assertForbidden();
    }

    public function test_support_ticket_notifies_admins(): void
    {
        $this->actingAs($this->user);

        $admin = User::where('email', 'admin@checkyourkyc.in')->first()
            ?? User::role('super_admin')->first();
        $this->assertNotNull($admin, 'super admin must exist for support routing');

        $this->post('/dashboard/support', [
            'subject' => 'Integration help',
            'message' => 'Please help with PAN verify.',
        ])->assertRedirect()->assertSessionHas('status');

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $admin->id,
            'type' => SupportTicketNotification::class,
        ]);
    }

    public function test_customer_cannot_reach_admin_console(): void
    {
        $this->actingAs($this->user);

        $this->get('/admin')->assertForbidden();
        $this->get('/admin/pricing')->assertForbidden();
        $this->get('/admin/wallets')->assertForbidden();
    }
}

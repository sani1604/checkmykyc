<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Organisation;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Tests\Concerns\RefreshesDatabaseSafely;
use Tests\TestCase;

/**
 * PRD §7.7 — super admin can manage customers: request (rate) limits,
 * verify/suspend, thresholds, permissions and IP whitelist.
 */
class AdminCustomersTest extends TestCase
{
    use RefreshesDatabaseSafely;

    protected function setUp(): void
    {
        parent::setUp();

        $this->refreshDatabaseSafely();

        foreach (['super_admin', 'operations_manager', 'finance_manager', 'customer'] as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }
    }

    private function makeUser(string $role): User
    {
        $org = Organisation::create(['name' => 'RBAC Org ' . uniqid()]);

        $user = User::create([
            'organisation_id' => $org->id,
            'name' => 'Admin User',
            'email' => uniqid('admin') . '@example.com',
            'password' => 'Secret@123',
            'email_verified_at' => now(),
        ]);
        $user->assignRole($role);

        return $user;
    }

    private function makeBusiness(array $attributes = []): Organisation
    {
        return Organisation::create(array_merge([
            'name' => 'Acme Retail Pvt Ltd',
            'contact_name' => 'Ravi Kumar',
            'email' => 'billing@acme.example',
            'verification_status' => 'pending',
            'status' => 'active',
            'rate_limit_per_min' => 60,
            'min_balance' => 0,
            'low_balance_threshold' => 100,
        ], $attributes));
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'rate_limit_per_min' => 60,
            'verification_status' => 'verified',
            'status' => 'active',
            'min_balance' => 0,
            'low_balance_threshold' => 100,
            'ip_whitelist' => '',
        ], $overrides);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin/customers')->assertRedirect('/login');
    }

    public function test_customer_role_cannot_manage_customers(): void
    {
        $customer = $this->makeUser('customer');
        $business = $this->makeBusiness();

        $this->actingAs($customer)->get('/admin/customers')->assertForbidden();
        $this->actingAs($customer)->get("/admin/customers/{$business->id}/edit")->assertForbidden();
        $this->actingAs($customer)
            ->put("/admin/customers/{$business->id}", $this->payload())
            ->assertForbidden();
    }

    public function test_super_admin_can_view_customers_screen(): void
    {
        $admin = $this->makeUser('super_admin');
        $business = $this->makeBusiness(['rate_limit_per_min' => 120]);

        $this->actingAs($admin)->get('/admin/customers')
            ->assertOk()
            ->assertSee('Acme Retail Pvt Ltd')
            ->assertSee('120');

        $this->actingAs($admin)->get("/admin/customers/{$business->id}/edit")
            ->assertOk()
            ->assertSee('Request limit')
            ->assertSee('IP whitelist');
    }

    public function test_super_admin_can_set_request_limit_for_business(): void
    {
        $admin = $this->makeUser('super_admin');
        $business = $this->makeBusiness(['rate_limit_per_min' => 60]);

        $this->actingAs($admin)
            ->put("/admin/customers/{$business->id}", $this->payload(['rate_limit_per_min' => 500]))
            ->assertRedirect(route('admin.customers.index'))
            ->assertSessionHas('status');

        $business->refresh();
        $this->assertSame(500, $business->rate_limit_per_min);

        $audit = AuditLog::where('action', 'customer.updated')
            ->where('entity', 'organisations')
            ->where('entity_id', $business->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($audit, 'Rate-limit change must be audit-logged.');
        $this->assertSame(60, (int) $audit->old_values['rate_limit_per_min']);
        $this->assertSame(500, (int) $audit->new_values['rate_limit_per_min']);
        $this->assertSame($admin->id, $audit->user_id);
    }

    public function test_request_limit_bounds_are_enforced(): void
    {
        $admin = $this->makeUser('super_admin');
        $business = $this->makeBusiness();

        $this->actingAs($admin)
            ->put("/admin/customers/{$business->id}", $this->payload(['rate_limit_per_min' => 0]))
            ->assertSessionHasErrors('rate_limit_per_min');

        $this->actingAs($admin)
            ->put("/admin/customers/{$business->id}", $this->payload(['rate_limit_per_min' => 10001]))
            ->assertSessionHasErrors('rate_limit_per_min');

        $this->assertSame(60, $business->fresh()->rate_limit_per_min);
    }

    public function test_operations_manager_can_update_business_settings(): void
    {
        $ops = $this->makeUser('operations_manager');
        $business = $this->makeBusiness();

        $this->actingAs($ops)
            ->put("/admin/customers/{$business->id}", $this->payload([
                'status' => 'suspended',
                'verification_status' => 'verified',
                'low_balance_threshold' => 250,
            ]))
            ->assertRedirect(route('admin.customers.index'));

        $business->refresh();
        $this->assertSame('suspended', $business->status);
        $this->assertSame('verified', $business->verification_status);
        $this->assertSame('250.00', $business->low_balance_threshold);

        $this->assertTrue(
            AuditLog::where('action', 'customer.updated')
                ->where('entity_id', $business->id)
                ->exists()
        );
    }

    public function test_ip_whitelist_and_category_permissions_are_saved(): void
    {
        $admin = $this->makeUser('super_admin');
        $business = $this->makeBusiness();
        $categoryId = \App\Models\ApiCategory::value('id');

        $this->actingAs($admin)
            ->put("/admin/customers/{$business->id}", $this->payload([
                'ip_whitelist' => "203.0.113.7\n2001:db8::1\n",
                'allowed_categories' => $categoryId !== null ? [$categoryId] : null,
            ]))
            ->assertRedirect(route('admin.customers.index'));

        $business->refresh();
        $this->assertSame(['203.0.113.7', '2001:db8::1'], $business->ip_whitelist);
        if ($categoryId !== null) {
            $this->assertSame([$categoryId], $business->allowed_categories);
        }

        // Blank whitelist / no checkboxes = unrestricted.
        $this->actingAs($admin)
            ->put("/admin/customers/{$business->id}", $this->payload([
                'ip_whitelist' => '',
                'allowed_categories' => null,
            ]))
            ->assertRedirect(route('admin.customers.index'));

        $business->refresh();
        $this->assertNull($business->ip_whitelist);
        $this->assertNull($business->allowed_categories);
    }

    public function test_invalid_ip_whitelist_is_rejected(): void
    {
        $admin = $this->makeUser('super_admin');
        $business = $this->makeBusiness();

        $this->actingAs($admin)
            ->put("/admin/customers/{$business->id}", $this->payload([
                'ip_whitelist' => "203.0.113.7\nnot-an-ip",
            ]))
            ->assertSessionHasErrors('ip_whitelist.1');
    }

    public function test_no_change_saves_are_not_audited(): void
    {
        $admin = $this->makeUser('super_admin');
        $business = $this->makeBusiness([
            'verification_status' => 'verified',
            'rate_limit_per_min' => 60,
        ]);

        $before = AuditLog::where('action', 'customer.updated')->count();

        $this->actingAs($admin)
            ->put("/admin/customers/{$business->id}", $this->payload())
            ->assertSessionHas('status');

        $this->assertSame($before, AuditLog::where('action', 'customer.updated')->count());
    }
}

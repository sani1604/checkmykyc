<?php

namespace Tests\Feature;

use App\Models\Organisation;
use App\Models\User;
use Tests\Concerns\RefreshesDatabaseSafely;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * PRD §7 — admin area restricted to back-office roles; customers get 403.
 */
class RbacTest extends TestCase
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
        $org = Organisation::create(['name' => 'RBAC Org']);

        $user = User::create([
            'organisation_id' => $org->id,
            'name' => 'RBAC User',
            'email' => uniqid('rbac') . '@example.com',
            'password' => 'Secret@123',
            'email_verified_at' => now(),
        ]);
        $user->assignRole($role);

        return $user;
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/admin')->assertRedirect('/login');
    }

    public function test_customer_cannot_access_admin_area(): void
    {
        $user = $this->makeUser('customer');

        $this->actingAs($user)->get('/admin')->assertForbidden();
        $this->actingAs($user)->get('/dashboard')->assertOk();
    }

    public function test_super_admin_can_access_admin_area(): void
    {
        $user = $this->makeUser('super_admin');

        $this->actingAs($user)->get('/admin')->assertOk();
    }

    public function test_operations_manager_can_access_admin_area(): void
    {
        $user = $this->makeUser('operations_manager');

        $this->actingAs($user)->get('/admin')->assertOk();
    }

    public function test_unverified_user_is_redirected_to_verify_notice(): void
    {
        $user = $this->makeUser('customer');
        $user->email_verified_at = null;
        $user->save();

        $this->actingAs($user)->get('/dashboard')->assertRedirect('/email/verify');
    }
}

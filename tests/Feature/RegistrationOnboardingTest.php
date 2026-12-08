<?php

namespace Tests\Feature;

use App\Models\Organisation;
use App\Models\User;
use App\Notifications\BrandedVerifyEmail;
use App\Notifications\WelcomeNotification;
use Tests\Concerns\RefreshesDatabaseSafely;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * PRD §1 / §13 — registration creates org + user + ₹500 trial wallet
 * and sends the welcome + verification emails.
 */
class RegistrationOnboardingTest extends TestCase
{
    use RefreshesDatabaseSafely;

    protected function setUp(): void
    {
        parent::setUp();

        $this->refreshDatabaseSafely();

        foreach (['customer', 'customer_owner'] as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }
    }

    public function test_register_creates_org_user_trial_wallet_and_sends_emails(): void
    {
        Notification::fake();

        $response = $this->post('/register', [
            'name' => 'Ada Founder',
            'email' => 'ada@example.com',
            'mobile' => '+91 98111 22333',
            'organisation_name' => 'Ada Ventures Pvt Ltd',
            'business_type' => 'Private Limited',
            'password' => 'Secret@123',
            'password_confirmation' => 'Secret@123',
            'terms' => '1',
        ]);

        $response->assertRedirect('/dashboard');

        $user = User::where('email', 'ada@example.com')->firstOrFail();
        $this->assertNotNull($user->organisation_id);

        $org = Organisation::findOrFail($user->organisation_id);
        $this->assertSame('Ada Ventures Pvt Ltd', $org->name);
        $this->assertSame('active', $org->status);

        // Roles: customer + owner sub-role.
        $this->assertTrue($user->hasRole('customer'));
        $this->assertTrue($user->hasRole('customer_owner'));

        // ₹500 trial credited idempotently.
        $wallet = $org->wallet;
        $this->assertNotNull($wallet);
        $this->assertSame(500.00, (float) $wallet->balance);
        $this->assertSame(1, $wallet->transactions()->where('idempotency_key', 'trial-credit-' . $org->id)->count());

        // Emails: welcome + verification.
        Notification::assertSentTo($user, WelcomeNotification::class);
        Notification::assertSentTo($user, BrandedVerifyEmail::class);

        // New account must verify e-mail before dashboard access.
        $this->assertNull($user->email_verified_at);
    }

    public function test_duplicate_email_is_rejected(): void
    {
        Notification::fake();

        $payload = [
            'name' => 'Ada Founder',
            'email' => 'dup@example.com',
            'mobile' => '+91 98111 22333',
            'organisation_name' => 'Dup Org',
            'password' => 'Secret@123',
            'password_confirmation' => 'Secret@123',
            'terms' => '1',
        ];

        $this->post('/register', $payload)->assertRedirect('/dashboard');

        // Registration logs the user in; log out so the next attempt reaches
        // the validator as a guest (Fortify's routes sit behind `guest`).
        auth()->logout();

        $this->post('/register', $payload)->assertSessionHasErrors('email');

        $this->assertSame(1, User::where('email', 'dup@example.com')->count());
        $this->assertSame(1, Organisation::where('name', 'Dup Org')->count());
    }
}

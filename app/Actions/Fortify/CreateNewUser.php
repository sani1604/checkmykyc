<?php

namespace App\Actions\Fortify;

use App\Enums\WalletTransactionType;
use App\Models\Organisation;
use App\Models\User;
use App\Notifications\WelcomeNotification;
use App\Services\Wallet\WalletService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    public function __construct(private WalletService $wallets)
    {
    }

    /**
     * Validate and create a new organisation + owner user, then fund
     * the trial wallet (₹500 = 100 checks / 30 days, PRD §17).
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'mobile' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'organisation_name' => ['required', 'string', 'max:120'],
            'business_type' => ['nullable', 'string', 'max:60'],
            'password' => $this->passwordRules(),
            'terms' => ['accepted'],
        ], [
            'terms.accepted' => 'Please accept the terms to continue.',
            'mobile.regex' => 'Please enter a valid mobile number.',
        ])->validate();

        return DB::transaction(function () use ($input) {
            $organisation = Organisation::create([
                'name' => $input['organisation_name'],
                'contact_name' => $input['name'],
                'email' => $input['email'],
                'mobile' => $input['mobile'],
                'business_type' => $input['business_type'] ?? null,
                'verification_status' => 'pending',
                'status' => 'active',
            ]);

            $user = User::create([
                'organisation_id' => $organisation->id,
                'name' => $input['name'],
                'email' => $input['email'],
                'mobile' => $input['mobile'],
                'role' => 'customer',
                'status' => 'active',
                'password' => $input['password'],
            ]);

            $user->assignRole('customer');
            $user->assignRole('customer_owner');

            // ₹500 trial credit = 100 checks / 30 days (no free plan).
            $this->wallets->credit(
                $organisation,
                500.00,
                WalletTransactionType::Credit,
                [
                    'note' => 'Trial credit: ₹500 / 100 checks / 30 days',
                    'idempotency_key' => 'trial-credit-'.$organisation->id,
                ],
            );

            $user->notify(new WelcomeNotification($organisation));

            return $user;
        });
    }
}

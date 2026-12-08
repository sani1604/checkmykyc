<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::firstOrCreate(
            ['email' => 'admin@checkyourkyc.in'],
            [
                'name' => 'Platform Admin',
                'role' => 'super_admin',
                'status' => 'active',
                'password' => 'Admin@123!',
                'email_verified_at' => now(),
            ],
        );

        $user->assignRole('super_admin');
    }
}

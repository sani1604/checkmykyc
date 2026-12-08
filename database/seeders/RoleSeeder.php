<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            // Platform roles (PRD §2)
            'super_admin',
            'operations_manager',
            'finance_manager',
            // Organisation account
            'customer',
            // Customer team sub-roles
            'customer_owner',
            'customer_admin',
            'customer_developer',
            'customer_viewer',
        ];

        foreach ($roles as $role) {
            Role::findOrCreate($role, 'web');
        }
    }
}

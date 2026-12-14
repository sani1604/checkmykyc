<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            SuperAdminSeeder::class,
            SettingSeeder::class,
            CatalogueSeeder::class,
            ProviderSeeder::class,
            SandboxProviderSeeder::class,
            DeveloperTestSeeder::class,
            OnboardingSeeder::class,
        ]);
    }
}

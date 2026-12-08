<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            'default_markup_percent' => '20',
            'tax_percent' => '18',
            'low_balance_alert_threshold' => '100',
            'trial_amount' => '500',
            'trial_checks' => '100',
            'trial_days' => '30',
            'refund_approval_threshold' => '5000',
            'support_email' => 'support@checkyourkyc.in',
        ];

        foreach ($settings as $key => $value) {
            Setting::set($key, $value, 'general');
        }
    }
}

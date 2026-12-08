<?php

namespace App\Http\Controllers\Admin;

use App\Models\Setting;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * System Settings (PRD §7.15): markup defaults, tax %, low-balance alerts.
 */
class SettingController extends Controller
{
    private const KEYS = [
        'default_markup_percent' => '10',
        'tax_percent' => '18',
        'low_balance_alert_enabled' => '1',
        'low_balance_email' => 'support@checkyourkyc.in',
        'registration_trial_amount' => '500',
        'registration_trial_checks' => '100',
        'registration_trial_days' => '30',
    ];

    public function index()
    {
        $settings = [];
        foreach (self::KEYS as $key => $default) {
            $settings[$key] = Setting::get($key, $default);
        }

        return view('admin.settings.index', compact('settings'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'default_markup_percent' => ['required', 'numeric', 'min:0', 'max:1000'],
            'tax_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'low_balance_alert_enabled' => ['required', 'in:0,1'],
            'low_balance_email' => ['required', 'email'],
            'registration_trial_amount' => ['required', 'integer', 'min:0'],
            'registration_trial_checks' => ['required', 'integer', 'min:0'],
            'registration_trial_days' => ['required', 'integer', 'min:1'],
        ]);

        $old = [];
        foreach ($data as $key => $value) {
            $old[$key] = Setting::get($key, self::KEYS[$key] ?? null);
            Setting::set($key, (string) $value, 'general');
        }

        AuditLogger::log('settings.updated', 'setting', null, $old, $data);

        return back()->with('status', 'Settings saved.');
    }
}

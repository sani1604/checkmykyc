@extends('layouts.dashboard')

@section('title', 'System Settings')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">System Settings</h1>
            <p class="mt-1 text-sm text-slate-500">Defaults for markup, tax, alerts and the signup trial (PRD §7.15).</p>
        </div>
        <a href="{{ route('admin.overview') }}" class="text-sm font-medium text-indigo-600 hover:underline">← Admin dashboard</a>
    </div>

    @if (session('status'))
        <div class="mb-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-700 ring-1 ring-inset ring-emerald-200">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('admin.settings.update') }}" class="max-w-2xl rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        @csrf @method('PUT')

        <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Pricing &amp; tax</h2>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <div>
                <label class="block text-sm font-medium text-slate-700">Default markup (%)</label>
                <input type="number" step="0.1" min="0" name="default_markup_percent" value="{{ $settings['default_markup_percent'] }}" required
                       class="mt-1.5 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700">GST / tax (%)</label>
                <input type="number" step="0.1" min="0" max="100" name="tax_percent" value="{{ $settings['tax_percent'] }}" required
                       class="mt-1.5 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            </div>
        </div>

        <h2 class="mt-6 text-sm font-semibold uppercase tracking-wide text-slate-500">Alerts</h2>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <div>
                <label class="block text-sm font-medium text-slate-700">Low-balance alerts</label>
                <select name="low_balance_alert_enabled" class="mt-1.5 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="1" @selected($settings['low_balance_alert_enabled'] === '1')>enabled</option>
                    <option value="0" @selected($settings['low_balance_alert_enabled'] === '0')>disabled</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700">Alert recipient</label>
                <input type="email" name="low_balance_email" value="{{ $settings['low_balance_email'] }}" required
                       class="mt-1.5 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            </div>
        </div>

        <h2 class="mt-6 text-sm font-semibold uppercase tracking-wide text-slate-500">Signup trial (new accounts)</h2>
        <div class="mt-4 grid gap-4 sm:grid-cols-3">
            <div>
                <label class="block text-sm font-medium text-slate-700">Credit (₹)</label>
                <input type="number" min="0" name="registration_trial_amount" value="{{ $settings['registration_trial_amount'] }}" required
                       class="mt-1.5 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700">Checks</label>
                <input type="number" min="0" name="registration_trial_checks" value="{{ $settings['registration_trial_checks'] }}" required
                       class="mt-1.5 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700">Days</label>
                <input type="number" min="1" name="registration_trial_days" value="{{ $settings['registration_trial_days'] }}" required
                       class="mt-1.5 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            </div>
        </div>
        @error('default_markup_percent')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
        @error('tax_percent')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror

        <div class="mt-6 flex items-center gap-3">
            <button class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">
                Save settings
            </button>
            <span class="text-xs text-slate-400">Changes are audit-logged.</span>
        </div>
    </form>
@endsection

@extends('layouts.dashboard')

@section('title', 'Account Settings')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900">Account Settings</h1>
        <p class="mt-1 text-sm text-slate-500">Your profile, login password and organisation invoice details (PRD §8.12).</p>
    </div>

    @if (session('status'))
        <div class="mb-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-700 ring-1 ring-inset ring-emerald-200">{{ session('status') }}</div>
    @endif

    <div class="grid gap-6 lg:grid-cols-2">
        <form method="POST" action="{{ route('dashboard.account.update') }}" class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            @csrf
            @method('PUT')
            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Your profile</h2>

            <div class="mt-4 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700">Name</label>
                    <input name="name" value="{{ old('name', $user->name) }}" required
                           class="mt-1.5 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Mobile</label>
                    <input name="mobile" value="{{ old('mobile', $user->mobile) }}"
                           class="mt-1.5 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-sm font-medium text-slate-700">New password</label>
                        <input type="password" name="new_password" autocomplete="new-password"
                               class="mt-1.5 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Confirm new password</label>
                        <input type="password" name="new_password_confirmation" autocomplete="new-password"
                               class="mt-1.5 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Current password <span class="font-normal text-slate-400">(required to change password)</span></label>
                    <input type="password" name="current_password" autocomplete="current-password"
                           class="mt-1.5 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    @error('current_password')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
            </div>

            <h2 class="mt-6 text-sm font-semibold uppercase tracking-wide text-slate-500">Organisation & invoicing</h2>
            <div class="mt-4 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700">Organisation name</label>
                    <input name="organisation_name" value="{{ old('organisation_name', $organisation->name) }}" required
                           class="mt-1.5 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-sm font-medium text-slate-700">GSTIN</label>
                        <input name="gstin" value="{{ old('gstin', $organisation->gstin) }}" placeholder="07AAAAA0000A1Z5"
                               class="mt-1.5 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Business type</label>
                        <input name="business_type" value="{{ old('business_type', $organisation->business_type) }}"
                               class="mt-1.5 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Website</label>
                    <input name="website" value="{{ old('website', $organisation->website) }}" placeholder="https://"
                           class="mt-1.5 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    @error('website')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Registered address <span class="font-normal text-slate-400">(printed on invoices)</span></label>
                    <textarea name="address" rows="2"
                              class="mt-1.5 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('address', $organisation->address) }}</textarea>
                </div>
            </div>

            <div class="mt-6 flex items-center gap-3">
                <button class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">Save settings</button>
                <span class="text-xs text-slate-400">Changes are audit-logged.</span>
            </div>
        </form>

        <div class="space-y-6">
            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Account status</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex justify-between"><dt class="text-slate-500">Email</dt><dd class="font-medium text-slate-800">{{ $user->email }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Role</dt><dd class="font-medium text-slate-800">{{ $user->role ?? 'member' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Organisation status</dt>
                        <dd><span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $organisation->status === 'active' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">{{ $organisation->status }}</span></dd>
                    </div>
                    <div class="flex justify-between"><dt class="text-slate-500">Verification</dt>
                        <dd><span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $organisation->verification_status === 'verified' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">{{ $organisation->verification_status }}</span></dd>
                    </div>
                    <div class="flex justify-between"><dt class="text-slate-500">Request limit</dt><dd class="font-medium text-slate-800">{{ number_format($organisation->rate_limit_per_min) }}/min</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Member since</dt><dd class="font-medium text-slate-800">{{ $organisation->created_at?->format('d M Y') }}</dd></div>
                </dl>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Data & privacy</h2>
                <p class="mt-3 text-sm leading-6 text-slate-600">
                    We store the minimum personal data needed to run verifications. Request payloads are redacted
                    before logging (PAN, names and dates of birth are masked), and you can request full export or
                    deletion of your data any time at
                    <a href="mailto:support@checkyourkyc.in" class="text-indigo-600 hover:underline">support@checkyourkyc.in</a>.
                </p>
            </div>
        </div>
    </div>
@endsection

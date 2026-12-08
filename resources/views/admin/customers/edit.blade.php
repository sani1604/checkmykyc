@extends('layouts.dashboard')

@section('title', 'Manage ' . $organisation->name)

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <div class="text-xs font-medium uppercase tracking-wide text-slate-400">
                <a href="{{ route('admin.customers.index') }}" class="hover:text-slate-600">Customers</a>
                / Manage
            </div>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">{{ $organisation->name }}</h1>
            <p class="mt-1 text-sm text-slate-500">
                {{ $organisation->contact_name ?? '—' }}
                {{ $organisation->email ? '· ' . $organisation->email : '' }}
                {{ $organisation->mobile ? '· ' . $organisation->mobile : '' }}
            </p>
        </div>
        <div class="text-right text-sm text-slate-500">
            <div>
                Wallet:
                <span class="font-semibold text-slate-700">
                    {{ $organisation->wallet ? '₹' . number_format((float) $organisation->wallet->balance, 2) : '—' }}
                </span>
            </div>
            <div>
                API keys:
                <span class="font-semibold text-slate-700">{{ $organisation->apiKeys()->count() }}</span>
            </div>
        </div>
    </div>

    @if ($errors->any())
        <div class="mb-4 rounded-lg bg-rose-50 px-4 py-3 text-sm text-rose-700 ring-1 ring-rose-200">
            <p class="font-medium">Please fix the following:</p>
            <ul class="mt-1 list-inside list-disc space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.customers.update', $organisation) }}">
        @csrf
        @method('PUT')

        <div class="grid gap-6 lg:grid-cols-2">
            {{-- Request limit + account state --}}
            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-base font-semibold text-slate-900">Request limit &amp; account</h2>
                <p class="mt-1 text-xs text-slate-500">
                    The request limit applies to the whole business (all of its API keys combined).
                    The gateway rejects requests over the limit with <code class="rounded bg-slate-100 px-1">429</code>.
                </p>

                <div class="mt-5">
                    <label for="rate_limit_per_min" class="block text-sm font-medium text-slate-700">
                        Request limit (requests per minute)
                    </label>
                    <input type="number" id="rate_limit_per_min" name="rate_limit_per_min"
                           min="1" max="10000" required
                           value="{{ old('rate_limit_per_min', $organisation->rate_limit_per_min) }}"
                           class="mt-1 block w-40 rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <p class="mt-1 text-xs text-slate-400">Allowed range: 1 – 10,000 per minute.</p>
                </div>

                <div class="mt-5 grid grid-cols-2 gap-4">
                    <div>
                        <label for="status" class="block text-sm font-medium text-slate-700">Account status</label>
                        <select id="status" name="status"
                                class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="active" @selected(old('status', $organisation->status) === 'active')>Active</option>
                            <option value="suspended" @selected(old('status', $organisation->status) === 'suspended')>Suspended</option>
                        </select>
                        <p class="mt-1 text-xs text-slate-400">Suspended businesses are blocked at the gateway.</p>
                    </div>
                    <div>
                        <label for="verification_status" class="block text-sm font-medium text-slate-700">Verification</label>
                        <select id="verification_status" name="verification_status"
                                class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="pending" @selected(old('verification_status', $organisation->verification_status) === 'pending')>Pending</option>
                            <option value="verified" @selected(old('verification_status', $organisation->verification_status) === 'verified')>Verified</option>
                            <option value="rejected" @selected(old('verification_status', $organisation->verification_status) === 'rejected')>Rejected</option>
                        </select>
                        <p class="mt-1 text-xs text-slate-400">KYC/KYB review outcome for the business.</p>
                    </div>
                </div>

                <div class="mt-5 grid grid-cols-2 gap-4">
                    <div>
                        <label for="min_balance" class="block text-sm font-medium text-slate-700">Minimum balance (₹)</label>
                        <input type="number" step="0.01" min="0" id="min_balance" name="min_balance" required
                               value="{{ old('min_balance', $organisation->min_balance) }}"
                               class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <p class="mt-1 text-xs text-slate-400">Balance must stay above this to keep calling.</p>
                    </div>
                    <div>
                        <label for="low_balance_threshold" class="block text-sm font-medium text-slate-700">Low-balance alert (₹)</label>
                        <input type="number" step="0.01" min="0" id="low_balance_threshold" name="low_balance_threshold" required
                               value="{{ old('low_balance_threshold', $organisation->low_balance_threshold) }}"
                               class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <p class="mt-1 text-xs text-slate-400">Notify the customer below this balance.</p>
                    </div>
                </div>
            </div>

            {{-- Permissions + IP whitelist --}}
            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-base font-semibold text-slate-900">Permissions</h2>

                <div class="mt-4">
                    <p class="text-sm font-medium text-slate-700">Allowed API categories</p>
                    <p class="mt-0.5 text-xs text-slate-400">
                        Leave all unchecked to allow every category.
                        @if ($organisation->allowed_categories)
                            Currently restricted to {{ count($organisation->allowed_categories) }} {{ count($organisation->allowed_categories) === 1 ? 'category' : 'categories' }}.
                        @else
                            Currently unrestricted.
                        @endif
                    </p>
                    <div class="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-2">
                        @foreach ($categories as $category)
                            <label class="flex items-center gap-2 rounded-lg border border-slate-100 px-3 py-2 text-sm text-slate-700 hover:bg-slate-50">
                                <input type="checkbox" name="allowed_categories[]" value="{{ $category->id }}"
                                       class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                       @checked(in_array($category->id, old('allowed_categories', $organisation->allowed_categories ?? []), true))>
                                {{ $category->name }}
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="mt-6">
                    <label for="ip_whitelist" class="block text-sm font-medium text-slate-700">IP whitelist</label>
                    <p class="mt-0.5 text-xs text-slate-400">
                        One IPv4/IPv6 address or CIDR range per line. Leave empty to allow calls from any IP.
                    </p>
                    <textarea id="ip_whitelist" name="ip_whitelist" rows="5"
                              placeholder="203.0.113.7&#10;2001:db8::/32"
                              class="mt-1 block w-full rounded-lg border-slate-300 font-mono text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('ip_whitelist', is_array($organisation->ip_whitelist) ? implode("\n", $organisation->ip_whitelist) : '') }}</textarea>
                </div>
            </div>
        </div>

        <div class="mt-6 flex items-center gap-3">
            <button class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">
                Save settings
            </button>
            <a href="{{ route('admin.customers.index') }}" class="text-sm font-medium text-slate-500 hover:text-slate-700">
                Cancel
            </a>
        </div>
    </form>
@endsection

@extends('layouts.dashboard')

@section('title', 'Customers')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Customers</h1>
            <p class="mt-1 text-sm text-slate-500">
                Businesses on the platform — verification, account status and per-business request limits.
            </p>
        </div>
        <a href="{{ route('admin.overview') }}" class="text-sm font-medium text-indigo-600 hover:underline">
            ← Admin dashboard
        </a>
    </div>

    @if (session('status'))
        <div class="mb-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-700 ring-1 ring-emerald-200">
            {{ session('status') }}
        </div>
    @endif

    <form method="GET" action="{{ route('admin.customers.index') }}" class="mb-4 flex flex-wrap items-center gap-2">
        <input type="text" name="q" value="{{ $q }}" placeholder="Search name, contact or email…"
               class="w-64 rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
        <select name="status" class="rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            <option value="">All statuses</option>
            <option value="active" @selected($status === 'active')>Active</option>
            <option value="suspended" @selected($status === 'suspended')>Suspended</option>
        </select>
        <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-slate-800">
            Filter
        </button>
        @if ($q !== '' || $status)
            <a href="{{ route('admin.customers.index') }}" class="text-sm text-slate-500 hover:text-slate-700">Clear</a>
        @endif
    </form>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-100 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-5 py-3">Business</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3">Verification</th>
                    <th class="px-5 py-3 text-right">Request limit</th>
                    <th class="px-5 py-3 text-right">Wallet</th>
                    <th class="px-5 py-3 text-right">Users</th>
                    <th class="px-5 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-50">
                @forelse ($organisations as $org)
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-5 py-3.5">
                            <p class="font-medium text-slate-900">{{ $org->name }}</p>
                            <p class="mt-0.5 text-xs text-slate-400">
                                {{ $org->contact_name ?? '—' }}{{ $org->email ? ' · ' . $org->email : '' }}
                            </p>
                        </td>
                        <td class="px-5 py-3.5">
                            @if ($org->status === 'active')
                                <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-200">Active</span>
                            @else
                                <span class="rounded-full bg-rose-50 px-2.5 py-0.5 text-xs font-semibold text-rose-700 ring-1 ring-rose-200">Suspended</span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5">
                            @if ($org->verification_status === 'verified')
                                <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-200">Verified</span>
                            @elseif ($org->verification_status === 'pending')
                                <span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-700 ring-1 ring-amber-200">Pending</span>
                            @else
                                <span class="rounded-full bg-rose-50 px-2.5 py-0.5 text-xs font-semibold text-rose-700 ring-1 ring-rose-200">Rejected</span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 text-right font-medium text-slate-700">
                            {{ number_format($org->rate_limit_per_min) }}<span class="font-normal text-slate-400">/min</span>
                        </td>
                        <td class="px-5 py-3.5 text-right text-slate-600">
                            {{ $org->wallet ? '₹' . number_format((float) $org->wallet->balance, 2) : '—' }}
                        </td>
                        <td class="px-5 py-3.5 text-right text-slate-600">{{ $org->users_count }}</td>
                        <td class="px-5 py-3.5 text-right">
                            <a href="{{ route('admin.customers.edit', $org) }}"
                               class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-indigo-600 hover:bg-indigo-50">
                                Manage
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-5 py-10 text-center text-sm text-slate-400">
                            No businesses match this filter.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $organisations->links() }}
    </div>
@endsection

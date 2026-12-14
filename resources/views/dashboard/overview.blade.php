@extends('layouts.dashboard')

@section('title', 'Overview')

@section('content')
<div class="mx-auto max-w-6xl space-y-6">
    {{-- Onboarding wizard --}}
    @unless ($onboarding_complete)
        <div class="overflow-hidden rounded-2xl border border-indigo-200 bg-gradient-to-br from-indigo-50 to-white shadow-sm">
            <div class="border-b border-indigo-100 px-6 py-4">
                <h2 class="font-semibold text-slate-900">Get set up — you're almost live 🚀</h2>
                <p class="text-sm text-slate-500">Finish these steps to make your first verification call.</p>
            </div>
            <div class="grid gap-4 px-6 py-5 sm:grid-cols-2 lg:grid-cols-4">
                @php
                    $steps = [
                        ['done' => $onboarding['email_verified'], 'title' => 'Verify your email', 'desc' => 'Confirm your address to secure the account.', 'cta' => null],
                        ['done' => $onboarding['wallet_funded'], 'title' => 'Trial wallet funded', 'desc' => '₹500 credit = 100 checks, valid 30 days.', 'cta' => null],
                        ['done' => $onboarding['key_created'], 'title' => 'Create a test API key', 'desc' => 'Your key is shown once — copy it safely.', 'cta' => ['label' => 'Create API key', 'href' => route('dashboard.api-keys.index')]],
                        ['done' => $onboarding['first_call'], 'title' => 'Make your first call', 'desc' => 'Use the key against the gateway API.', 'cta' => null],
                    ];
                @endphp
                @foreach ($steps as $i => $step)
                    <div class="rounded-xl border {{ $step['done'] ? 'border-emerald-200 bg-emerald-50/60' : 'border-slate-200 bg-white' }} p-4">
                        <div class="flex items-center gap-2">
                            <span class="flex h-6 w-6 items-center justify-center rounded-full text-xs font-bold {{ $step['done'] ? 'bg-emerald-500 text-white' : 'bg-slate-200 text-slate-500' }}">
                                {{ $step['done'] ? '✓' : $i + 1 }}
                            </span>
                            <span class="text-sm font-semibold text-slate-800">{{ $step['title'] }}</span>
                        </div>
                        <p class="mt-2 text-xs leading-5 text-slate-500">{{ $step['desc'] }}</p>
                        @if ($step['cta'] && ! $step['done'])
                            <a href="{{ $step['cta']['href'] }}" class="mt-3 inline-block rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-500">
                                {{ $step['cta']['label'] }}
                            </a>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endunless

    {{-- Client KYC onboarding — the core journey --}}
    <a href="{{ route('dashboard.onboarding.index') }}"
       class="group flex flex-wrap items-center justify-between gap-4 overflow-hidden rounded-2xl border border-indigo-200 bg-gradient-to-r from-indigo-600 via-indigo-500 to-violet-500 px-6 py-5 text-white shadow-md transition hover:shadow-lg">
        <div>
            <div class="flex items-center gap-2 text-sm font-bold uppercase tracking-wide text-indigo-100">
                <span class="text-lg">🪪</span> Client KYC Onboarding
            </div>
            <h2 class="mt-1 text-lg font-bold">Onboard your clients through KYC — in one guided flow</h2>
            <p class="mt-0.5 max-w-xl text-sm text-indigo-100">
                Business details → directors &amp; partners → documents → consent → review. Track every application's status live.
            </p>
        </div>
        <span class="rounded-xl bg-white px-5 py-2.5 text-sm font-bold text-indigo-700 shadow-sm transition group-hover:scale-105">
            Start onboarding →
        </span>
    </a>

    {{-- Stats --}}
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Wallet balance</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">₹{{ number_format($stats['balance'], 2) }}</p>
            <a href="{{ route('dashboard.wallet.index') }}" class="mt-1 inline-block text-xs font-medium text-indigo-600 hover:underline">View ledger →</a>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Requests today</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">{{ $stats['requests_today'] }}</p>
            <p class="mt-1 text-xs text-slate-400">{{ $stats['success_today'] }} successful</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Spend today</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">₹{{ number_format($stats['spend_today'], 2) }}</p>
            <p class="mt-1 text-xs text-slate-400">billed to wallet</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Active API keys</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">{{ $stats['api_keys'] }}</p>
            <a href="{{ route('dashboard.api-keys.index') }}" class="mt-1 inline-block text-xs font-medium text-indigo-600 hover:underline">Manage keys →</a>
        </div>
    </div>

    {{-- Quick links --}}
    <div class="grid gap-4 sm:grid-cols-3">
        <a href="{{ route('dashboard.catalogue.index') }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-indigo-300 hover:shadow">
            <h3 class="font-semibold text-slate-900">API Catalogue</h3>
            <p class="mt-1 text-sm text-slate-500">Browse available verifications and per-call prices.</p>
        </a>
        <a href="{{ route('dashboard.api-keys.index') }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-indigo-300 hover:shadow">
            <h3 class="font-semibold text-slate-900">API Keys</h3>
            <p class="mt-1 text-sm text-slate-500">Create test & live keys, revoke anytime.</p>
        </a>
        <a href="{{ route('dashboard.transactions.index') }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-indigo-300 hover:shadow">
            <h3 class="font-semibold text-slate-900">Transactions</h3>
            <p class="mt-1 text-sm text-slate-500">Invoice-style history of every API call.</p>
        </a>
    </div>
</div>
@endsection

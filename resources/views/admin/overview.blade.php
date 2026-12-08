@extends('layouts.dashboard')

@section('title', 'Admin')

@section('content')
<div class="mx-auto max-w-6xl space-y-6">
    <div>
        <h1 class="text-xl font-bold text-slate-900">Admin console</h1>
        <p class="text-sm text-slate-500">Platform health at a glance. Full CRUD screens (providers, routing, pricing) arrive in the next phase.</p>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @php
            $cards = [
                ['label' => 'Customers', 'value' => $stats['customers'], 'sub' => $stats['active_customers'].' active'],
                ['label' => 'Providers', 'value' => $stats['providers'], 'sub' => $stats['active_providers'].' active'],
                ['label' => 'Enabled APIs', 'value' => $stats['apis'], 'sub' => 'catalogue'],
                ['label' => 'Requests today', 'value' => $stats['requests_today'], 'sub' => 'all orgs'],
                ['label' => 'Revenue today', 'value' => '₹'.number_format($stats['revenue_today'], 2), 'sub' => 'gross'],
                ['label' => 'Provider cost', 'value' => '₹'.number_format($stats['provider_cost_today'], 2), 'sub' => 'today'],
                ['label' => 'Gross profit', 'value' => '₹'.number_format($stats['gross_profit_today'], 2), 'sub' => 'revenue − cost'],
                ['label' => 'Wallet liability', 'value' => '₹'.number_format($stats['wallet_liability'], 2), 'sub' => 'sum of balances'],
            ];
        @endphp
        @foreach ($cards as $card)
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">{{ $card['label'] }}</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">{{ $card['value'] }}</p>
                <p class="mt-1 text-xs text-slate-400">{{ $card['sub'] }}</p>
            </div>
        @endforeach
    </div>

    <div class="grid gap-4 lg:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold text-slate-700">Provider health</h2>
            <div class="mt-3 flex flex-wrap gap-2">
                @forelse (($stats['providers_by_health'] ?? []) as $status => $count)
                    <span class="rounded-full px-3 py-1 text-xs font-semibold
                        {{ $status === 'healthy' ? 'bg-emerald-100 text-emerald-700' : ($status === 'down' ? 'bg-rose-100 text-rose-700' : 'bg-slate-100 text-slate-600') }}">
                        {{ $status }}: {{ $count }}
                    </span>
                @empty
                    <span class="text-sm text-slate-400">No providers registered yet.</span>
                @endforelse
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold text-slate-700">Recent audit log</h2>
            <ul class="mt-3 space-y-2 text-sm">
                @forelse ($recentAudit as $log)
                    <li class="flex items-center justify-between gap-3">
                        <span class="truncate text-slate-600"><span class="font-medium text-slate-800">{{ $log->action }}</span> {{ $log->entity ? '· '.$log->entity.'#'.$log->entity_id : '' }}</span>
                        <span class="shrink-0 text-xs text-slate-400">{{ $log->created_at->diffForHumans() }}</span>
                    </li>
                @empty
                    <li class="text-slate-400">Nothing audited yet.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection

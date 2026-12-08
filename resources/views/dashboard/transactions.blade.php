@extends('layouts.dashboard')

@section('title', 'Transactions')

@section('content')
<div class="mx-auto max-w-5xl space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Transactions</h1>
            <p class="text-sm text-slate-500">Every API call, its status and what it cost — invoice style (PRD §8.7).</p>
        </div>
        <a href="{{ route('dashboard.transactions.export') }}"
           class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50">
            ⬇ Export CSV
        </a>
    </div>

    <form method="GET" action="{{ route('dashboard.transactions.index') }}" class="flex flex-wrap items-center gap-2">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Search request_id or idempotency key…"
               class="w-72 rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
        <select name="status" class="rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            <option value="">All statuses</option>
            @foreach (['success', 'business_rejection', 'validation_failed', 'provider_error', 'provider_timeout', 'refunded'] as $s)
                <option value="{{ $s }}" @selected(request('status') === $s)>{{ str_replace('_', ' ', $s) }}</option>
            @endforeach
        </select>
        <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-slate-800">Filter</button>
        @if (request('q') || request('status'))
            <a href="{{ route('dashboard.transactions.index') }}" class="text-sm text-slate-500 hover:text-slate-700">Clear</a>
        @endif
    </form>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-medium uppercase tracking-wide text-slate-400">
                <tr>
                    <th class="px-5 py-3">Request ID</th>
                    <th class="px-5 py-3">API</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3">Latency</th>
                    <th class="px-5 py-3 text-right">Price</th>
                    <th class="px-5 py-3">Date</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($transactions as $tx)
                    <tr>
                        <td class="px-5 py-3.5 font-mono text-xs text-slate-500">{{ $tx->public_request_id }}</td>
                        <td class="px-5 py-3.5 font-medium text-slate-800">{{ $tx->service?->name ?? '—' }}</td>
                        <td class="px-5 py-3.5">
                            <span class="rounded-full px-2 py-0.5 text-xs font-semibold
                                {{ $tx->status->value === 'success' ? 'bg-emerald-100 text-emerald-700' : ($tx->status->value === 'business_rejection' ? 'bg-amber-100 text-amber-700' : 'bg-rose-100 text-rose-700') }}">
                                {{ str_replace('_', ' ', $tx->status->value) }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 text-slate-500">{{ $tx->latency_ms !== null ? $tx->latency_ms.' ms' : '—' }}</td>
                        <td class="px-5 py-3.5 text-right font-medium text-slate-700">₹{{ number_format((float) $tx->customer_price, 2) }}</td>
                        <td class="px-5 py-3.5 text-slate-500">{{ $tx->created_at->format('d M, H:i') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-5 py-12 text-center">
                            <p class="text-slate-400">No transactions yet.</p>
                            <p class="mt-1 text-sm text-slate-400">They'll appear here as soon as you start making API calls with your key.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        <div class="px-5 py-3">{{ $transactions->links() }}</div>
    </div>
</div>
@endsection

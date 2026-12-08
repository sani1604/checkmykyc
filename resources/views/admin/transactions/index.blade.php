@extends('layouts.dashboard')

@section('title', 'Transactions')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Transactions</h1>
            <p class="mt-1 text-sm text-slate-500">Platform-wide call ledger with filters and refund actions (PRD §7.10).</p>
        </div>
        <a href="{{ route('admin.overview') }}" class="text-sm font-medium text-indigo-600 hover:underline">← Admin dashboard</a>
    </div>

    @if (session('status'))
        <div class="mb-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-700 ring-1 ring-inset ring-emerald-200">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="mb-4 rounded-lg bg-rose-50 px-4 py-3 text-sm text-rose-700 ring-1 ring-inset ring-rose-200">
            @foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach
        </div>
    @endif

    <form method="GET" action="{{ route('admin.transactions.index') }}" class="mb-4 flex flex-wrap items-center gap-2">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="request_id…"
               class="w-56 rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
        <select name="status" class="rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            <option value="">All statuses</option>
            @foreach (['success', 'business_rejection', 'validation_failed', 'provider_error', 'provider_timeout', 'refunded'] as $s)
                <option value="{{ $s }}" @selected(request('status') === $s)>{{ str_replace('_', ' ', $s) }}</option>
            @endforeach
        </select>
        <select name="organisation_id" class="rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            <option value="">All customers</option>
            @foreach ($organisations as $org)
                <option value="{{ $org->id }}" @selected((string) request('organisation_id') === (string) $org->id)>{{ $org->name }}</option>
            @endforeach
        </select>
        <select name="service_id" class="rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            <option value="">All APIs</option>
            @foreach ($services as $s)
                <option value="{{ $s->id }}" @selected((string) request('service_id') === (string) $s->id)>{{ $s->name }}</option>
            @endforeach
        </select>
        <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-slate-800">Filter</button>
    </form>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-100 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Request</th>
                    <th class="px-4 py-3">Customer</th>
                    <th class="px-4 py-3">API</th>
                    <th class="px-4 py-3">Provider</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Price</th>
                    <th class="px-4 py-3 text-right">Cost</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-50">
                @forelse ($transactions as $tx)
                    <tr>
                        <td class="px-4 py-3">
                            <code class="text-[11px] text-slate-600">{{ $tx->public_request_id }}</code>
                            <div class="text-[11px] text-slate-400">{{ $tx->created_at->format('d M, H:i') }} · {{ $tx->latency_ms ?? '—' }} ms</div>
                        </td>
                        <td class="px-4 py-3 text-slate-700">{{ $tx->organisation?->name ?? '—' }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $tx->service?->slug ?? '—' }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $tx->provider?->code ?? '—' }}
                            @if ($tx->failover_count > 0)
                                <span class="ml-1 rounded bg-amber-50 px-1 text-[10px] font-semibold text-amber-700">+{{ $tx->failover_count }} retry</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <span class="rounded-full px-2 py-0.5 text-xs font-semibold
                                {{ $tx->status->value === 'success' ? 'bg-emerald-50 text-emerald-700' : ($tx->status->value === 'business_rejection' ? 'bg-amber-50 text-amber-700' : 'bg-rose-50 text-rose-700') }}">
                                {{ str_replace('_', ' ', $tx->status->value) }}
                            </span>
                            @if ($tx->refund_status)
                                <span class="ml-1 text-[10px] font-semibold text-slate-400">{{ $tx->refund_status }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right font-medium text-slate-800">₹{{ number_format((float) $tx->customer_price, 2) }}</td>
                        <td class="px-4 py-3 text-right text-slate-500">₹{{ number_format((float) $tx->provider_cost, 2) }}</td>
                        <td class="px-4 py-3 text-right">
                            @if ($tx->billable && $tx->refund_status === null && $tx->status->value !== 'refunded')
                                <form method="POST" action="{{ route('admin.transactions.refund', $tx) }}" class="flex items-center justify-end gap-1.5"
                                      onsubmit="return confirm('Refund ₹{{ number_format((float) $tx->customer_price, 2) }} to this customer?')">
                                    @csrf
                                    <input name="reason" required placeholder="Reason" maxlength="300"
                                           class="w-36 rounded-lg border-slate-300 py-1 text-xs shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    <button class="text-xs font-semibold text-rose-600 hover:underline">Refund</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-10 text-center text-sm text-slate-400">No transactions match.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $transactions->links() }}</div>
@endsection

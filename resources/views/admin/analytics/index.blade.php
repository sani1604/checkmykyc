@extends('layouts.dashboard')

@section('title', 'Analytics')

@section('content')
    @php($canSeeMoney = auth()->user()->isSuperAdmin() || auth()->user()->hasRole('finance_manager'))

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Analytics</h1>
            <p class="mt-1 text-sm text-slate-500">Last 30 days — usage, revenue, provider cost, failovers (PRD §7.12).</p>
        </div>
        <a href="{{ route('admin.overview') }}" class="text-sm font-medium text-indigo-600 hover:underline">← Admin dashboard</a>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Requests</p>
            <p class="mt-2 text-2xl font-bold text-indigo-600">{{ number_format($totals['requests']) }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Success rate</p>
            <p class="mt-2 text-2xl font-bold text-emerald-600">
                {{ $totals['requests'] > 0 ? round($totals['success'] / $totals['requests'] * 100, 1) : 0 }}%
            </p>
        </div>
        @if ($canSeeMoney)
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Revenue</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">₹{{ number_format($totals['revenue'], 2) }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Gross margin</p>
                <p class="mt-2 text-2xl font-bold {{ $totals['margin'] >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                    ₹{{ number_format($totals['margin'], 2) }}
                </p>
                <p class="text-[11px] text-slate-400">cost ₹{{ number_format($totals['cost'], 2) }}</p>
            </div>
        @endif
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm lg:col-span-2">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Daily requests</h2>
            @if ($byDay->isEmpty())
                <p class="mt-6 text-center text-sm text-slate-400">No activity in the last 30 days.</p>
            @else
                <div class="mt-5 flex h-44 items-end gap-1.5">
                    @foreach ($byDay as $day)
                        @php($h = max(4, (int) round($day->requests / $maxDay * 100)))
                        <div class="group relative flex-1">
                            <div class="rounded-t bg-indigo-500 transition group-hover:bg-indigo-600" style="height: {{ $h }}px"></div>
                            <span class="pointer-events-none absolute -top-7 left-1/2 hidden -translate-x-1/2 whitespace-nowrap rounded bg-slate-900 px-1.5 py-0.5 text-[10px] text-white group-hover:block">
                                {{ \Illuminate\Support\Carbon::parse($day->day)->format('d M') }}: {{ $day->requests }}
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Status mix</h2>
            <ul class="mt-4 space-y-3 text-sm">
                @forelse ($byStatus as $row)
                    <li class="flex items-center justify-between">
                        <span class="text-slate-600">{{ str_replace('_', ' ', $row->status->value) }}</span>
                        <span class="font-semibold text-slate-800">{{ number_format($row->c) }}</span>
                    </li>
                @empty
                    <li class="text-sm text-slate-400">No data.</li>
                @endforelse
            </ul>
            <div class="mt-4 border-t border-slate-100 pt-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Wallet liability</p>
                <p class="mt-1 text-lg font-bold text-slate-900">₹{{ number_format($walletLiability, 2) }}</p>
            </div>
        </div>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-5 py-3">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">By API</h2>
            </div>
            <table class="min-w-full divide-y divide-slate-100 text-sm">
                <thead class="text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-2.5">API</th>
                        <th class="px-5 py-2.5 text-right">Requests</th>
                        <th class="px-5 py-2.5 text-right">Success</th>
                        @if ($canSeeMoney)
                            <th class="px-5 py-2.5 text-right">Revenue</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @forelse ($byApi as $row)
                        <tr>
                            <td class="px-5 py-3 font-medium text-slate-800">{{ $row->name }}</td>
                            <td class="px-5 py-3 text-right text-slate-600">{{ number_format($row->requests) }}</td>
                            <td class="px-5 py-3 text-right text-slate-600">{{ $row->requests > 0 ? round($row->successes / $row->requests * 100, 1) : 0 }}%</td>
                            @if ($canSeeMoney)
                                <td class="px-5 py-3 text-right font-medium text-slate-800">₹{{ number_format((float) $row->revenue, 2) }}</td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-5 py-6 text-center text-sm text-slate-400">No data.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-5 py-3">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">By provider</h2>
            </div>
            <table class="min-w-full divide-y divide-slate-100 text-sm">
                <thead class="text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-2.5">Provider</th>
                        <th class="px-5 py-2.5 text-right">Requests</th>
                        <th class="px-5 py-2.5 text-right">Failovers</th>
                        <th class="px-5 py-2.5 text-right">Avg latency</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @forelse ($byProvider as $row)
                        <tr>
                            <td class="px-5 py-3 font-medium text-slate-800">{{ $row->name }}</td>
                            <td class="px-5 py-3 text-right text-slate-600">{{ number_format($row->requests) }}</td>
                            <td class="px-5 py-3 text-right text-slate-600">{{ number_format((int) $row->failovers) }}</td>
                            <td class="px-5 py-3 text-right text-slate-600">{{ $row->avg_latency !== null ? round($row->avg_latency).' ms' : '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-5 py-6 text-center text-sm text-slate-400">No data.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

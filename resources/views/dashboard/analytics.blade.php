@extends('layouts.dashboard')

@section('title', 'Usage Analytics')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900">Usage Analytics</h1>
        <p class="mt-1 text-sm text-slate-500">Last 30 days — requests, success rate, spend and latency (PRD §8.6).</p>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ([
            ['Requests', number_format($total), 'indigo'],
            ['Success rate', $total > 0 ? round($success / $total * 100, 1).'%' : '—', 'emerald'],
            ['Billed', '₹'.number_format((float) $billed, 2), 'slate'],
            ['Avg latency', $avgLatency !== null ? round((float) $avgLatency).' ms' : '—', 'slate'],
        ] as [$label, $value, $tone])
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $label }}</p>
                <p class="mt-2 text-2xl font-bold {{ $tone === 'indigo' ? 'text-indigo-600' : ($tone === 'emerald' ? 'text-emerald-600' : 'text-slate-900') }}">{{ $value }}</p>
            </div>
        @endforeach
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm lg:col-span-2">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Daily requests</h2>
            @if ($byDay->isEmpty())
                <p class="mt-6 text-center text-sm text-slate-400">No requests in the last 30 days yet.</p>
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
                <div class="mt-2 flex justify-between text-xs text-slate-400">
                    <span>{{ \Illuminate\Support\Carbon::parse($byDay->first()->day)->format('d M') }}</span>
                    <span>{{ \Illuminate\Support\Carbon::parse($byDay->last()->day)->format('d M') }}</span>
                </div>
            @endif
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">By status</h2>
            <ul class="mt-4 space-y-3 text-sm">
                @forelse ($byStatus as $row)
                    <li class="flex items-center justify-between">
                        <span class="rounded-full px-2 py-0.5 text-xs font-semibold
                            {{ $row->status === 'success' ? 'bg-emerald-50 text-emerald-700' : ($row->status === 'business_rejection' ? 'bg-amber-50 text-amber-700' : 'bg-rose-50 text-rose-700') }}">
                            {{ str_replace('_', ' ', $row->status->value) }}
                        </span>
                        <span class="font-semibold text-slate-800">{{ number_format($row->c) }}</span>
                    </li>
                @empty
                    <li class="text-sm text-slate-400">No data yet.</li>
                @endforelse
            </ul>
        </div>
    </div>

    <div class="mt-6 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-6 py-4">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">By API</h2>
        </div>
        <table class="min-w-full divide-y divide-slate-100 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-6 py-3">API</th>
                    <th class="px-6 py-3 text-right">Requests</th>
                    <th class="px-6 py-3 text-right">Success</th>
                    <th class="px-6 py-3 text-right">Avg latency</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-50">
                @forelse ($byApi as $row)
                    <tr>
                        <td class="px-6 py-3 font-medium text-slate-800">{{ $row->name }}</td>
                        <td class="px-6 py-3 text-right text-slate-600">{{ number_format($row->requests) }}</td>
                        <td class="px-6 py-3 text-right text-slate-600">{{ $row->requests > 0 ? round($row->successes / $row->requests * 100, 1) : 0 }}%</td>
                        <td class="px-6 py-3 text-right text-slate-600">{{ $row->avg_latency !== null ? round($row->avg_latency).' ms' : '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-6 py-8 text-center text-sm text-slate-400">No requests yet — try the Playground.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection

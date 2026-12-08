@extends('layouts.dashboard')

@section('title', 'Provider Mapping')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Provider Mapping</h1>
            <p class="mt-1 text-sm text-slate-500">API × provider matrix — inline enable and priority (PRD §7.4).</p>
        </div>
        <a href="{{ route('admin.overview') }}" class="text-sm font-medium text-indigo-600 hover:underline">← Admin dashboard</a>
    </div>

    @if (session('status'))
        <div class="mb-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-700 ring-1 ring-inset ring-emerald-200">{{ session('status') }}</div>
    @endif

    <div class="space-y-6">
        @foreach ($services as $service)
            @php($rows = $mappings->get($service->id))
            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 bg-slate-50 px-5 py-3">
                    <h2 class="text-sm font-semibold text-slate-800">{{ $service->name }}
                        <code class="ml-1 text-xs font-normal text-slate-400">{{ $service->endpoint }}</code>
                    </h2>
                </div>
                @if ($rows && $rows->count())
                    <table class="min-w-full divide-y divide-slate-100 text-sm">
                        <thead class="text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-5 py-2.5">Provider</th>
                                <th class="px-5 py-2.5">Endpoint path</th>
                                <th class="px-5 py-2.5 text-right">Cost / call</th>
                                <th class="px-5 py-2.5 text-right">Priority</th>
                                <th class="px-5 py-2.5">Status</th>
                                <th class="px-5 py-2.5 text-right"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                            @foreach ($rows as $mapping)
                                <tr class="{{ $mapping->status === 'disabled' ? 'opacity-50' : '' }}">
                                    <td class="px-5 py-3">
                                        <span class="font-medium text-slate-800">{{ $mapping->provider->name }}</span>
                                        @if ($mapping->endpoint?->failover_eligible)
                                            <span class="ml-1.5 rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-500">failover-eligible</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3"><code class="text-xs text-slate-600">{{ $mapping->endpoint?->endpoint_path }}</code></td>
                                    <td class="px-5 py-3 text-right text-slate-600">₹{{ number_format((float) $mapping->cost_per_call, 2) }}</td>
                                    <td class="px-5 py-3 text-right">
                                        <form method="POST" action="{{ route('admin.mappings.update', $mapping) }}" class="flex items-center justify-end gap-1.5">
                                            @csrf @method('PUT')
                                            <input type="hidden" name="status" value="{{ $mapping->status }}">
                                            <input type="number" name="priority" value="{{ $mapping->priority }}" min="1" max="999"
                                                   class="w-16 rounded-lg border-slate-300 py-1 text-xs shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                            <button class="text-xs font-semibold text-indigo-600 hover:underline">Set</button>
                                        </form>
                                    </td>
                                    <td class="px-5 py-3">
                                        <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $mapping->status === 'active' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">{{ $mapping->status }}</span>
                                    </td>
                                    <td class="px-5 py-3 text-right">
                                        <form method="POST" action="{{ route('admin.mappings.toggle', $mapping) }}">
                                            @csrf
                                            <button class="text-xs font-semibold {{ $mapping->status === 'active' ? 'text-rose-600' : 'text-emerald-600' }} hover:underline">
                                                {{ $mapping->status === 'active' ? 'Disable' : 'Enable' }}
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @else
                    <p class="px-5 py-4 text-sm text-slate-400">No providers mapped yet.</p>
                @endif
            </div>
        @endforeach
    </div>
@endsection

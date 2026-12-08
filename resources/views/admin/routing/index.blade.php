@extends('layouts.dashboard')

@section('title', 'API Routing')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">API Routing</h1>
            <p class="mt-1 text-sm text-slate-500">Per-API mode, primary provider and failover — versioned, effective immediately (PRD §7.5).</p>
        </div>
        <a href="{{ route('admin.overview') }}" class="text-sm font-medium text-indigo-600 hover:underline">← Admin dashboard</a>
    </div>

    @if (session('status'))
        <div class="mb-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-700 ring-1 ring-inset ring-emerald-200">{{ session('status') }}</div>
    @endif

    <div class="space-y-4">
        @foreach ($services as $service)
            @php($config = $configs->get($service->id))
            @php($rows = $mappings->get($service->id, collect()))
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="font-semibold text-slate-900">{{ $service->name }}
                        <code class="ml-1 text-xs font-normal text-slate-400">{{ $service->endpoint }}</code>
                    </h2>
                    <span class="text-xs text-slate-400">
                        {{ $service->status }} · config v{{ $config?->version ?? 1 }}
                    </span>
                </div>

                <form method="POST" action="{{ route('admin.routing.update', $service->id) }}"
                      class="mt-4 flex flex-wrap items-end gap-4 border-t border-slate-100 pt-4">
                    @csrf @method('PUT')

                    <div>
                        <label class="block text-xs font-medium text-slate-500">Mode</label>
                        <select name="mode" class="mt-1 rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            @foreach (['priority', 'manual', 'weighted', 'cost_based'] as $mode)
                                <option value="{{ $mode }}" @selected(($config?->mode ?? 'priority') === $mode)>{{ $mode }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-500">Primary mapping</label>
                        <select name="primary_mapping_id" class="mt-1 rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">— auto by priority —</option>
                            @foreach ($rows as $mapping)
                                <option value="{{ $mapping->id }}" @selected($config?->primary_mapping_id === $mapping->id)>
                                    {{ $mapping->provider->code }} (p{{ $mapping->priority }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-500">Auto-failover</label>
                        <select name="auto_failover" class="mt-1 rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="1" @selected($config?->auto_failover ?? true)>on</option>
                            <option value="0" @selected(!($config?->auto_failover ?? true))>off</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-500">Max retries</label>
                        <input type="number" name="max_retries" min="0" max="5" value="{{ $config?->max_retries ?? 2 }}"
                               class="mt-1 w-20 rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>

                    <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-slate-800">
                        Save routing
                    </button>
                </form>

                <div class="mt-3 flex flex-wrap gap-1.5">
                    @forelse ($rows as $mapping)
                        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">
                            {{ $mapping->provider->code }} · p{{ $mapping->priority }} · {{ $mapping->status }}
                        </span>
                    @empty
                        <span class="text-xs text-slate-400">No active mappings.</span>
                    @endforelse
                </div>
            </div>
        @endforeach
    </div>
@endsection

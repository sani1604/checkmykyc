@extends('layouts.dashboard')

@section('title', 'Providers')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Providers</h1>
            <p class="mt-1 text-sm text-slate-500">Upstream vendors — status, priority, health and connectivity tests (PRD §7.2).</p>
        </div>
        <a href="{{ route('admin.overview') }}" class="text-sm font-medium text-indigo-600 hover:underline">← Admin dashboard</a>
    </div>

    @if (session('status'))
        <div class="mb-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-700 ring-1 ring-inset ring-emerald-200">{{ session('status') }}</div>
    @endif

    <div class="space-y-4">
        @foreach ($providers as $provider)
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-2">
                            <h2 class="font-semibold text-slate-900">{{ $provider->name }}</h2>
                            <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs text-slate-500">{{ $provider->code }}</code>
                            <span class="rounded-full px-2 py-0.5 text-xs font-semibold
                                {{ $provider->health_status === 'healthy' ? 'bg-emerald-50 text-emerald-700' : ($provider->health_status === 'degraded' ? 'bg-amber-50 text-amber-700' : 'bg-rose-50 text-rose-700') }}">
                                {{ $provider->health_status }}
                            </span>
                            <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $provider->status === 'active' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">{{ $provider->status }}</span>
                        </div>
                        <p class="mt-1 text-sm text-slate-500">
                            {{ $provider->description }}
                        </p>
                        <p class="mt-1 text-xs text-slate-400">
                            {{ $provider->base_url }} · {{ $provider->endpoints_count }} endpoints ·
                            {{ $provider->mappings_count }} mappings · priority {{ $provider->priority }} ·
                            timeout {{ $provider->timeout_ms }} ms ·
                            last check: {{ $provider->last_health_check_at?->diffForHumans() ?? 'never' }}
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <form method="POST" action="{{ route('admin.providers.test', $provider) }}">
                            @csrf
                            <button class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                ⚡ Test connectivity
                            </button>
                        </form>
                        @if (auth()->user()->isSuperAdmin())
                            <a href="{{ route('admin.providers.credentials', $provider) }}"
                               class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                🔒 Credentials
                            </a>
                        @endif
                    </div>
                </div>

                <form method="POST" action="{{ route('admin.providers.update', $provider) }}" class="mt-4 flex flex-wrap items-end gap-3 border-t border-slate-100 pt-4">
                    @csrf @method('PUT')
                    <div>
                        <label class="block text-xs font-medium text-slate-500">Status</label>
                        <select name="status" class="mt-1 rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="active" @selected($provider->status === 'active')>active</option>
                            <option value="inactive" @selected($provider->status === 'inactive')>inactive</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-500">Priority (lower wins)</label>
                        <input type="number" name="priority" value="{{ $provider->priority }}" min="0" max="999"
                               class="mt-1 w-24 rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-500">Timeout (ms)</label>
                        <input type="number" name="timeout_ms" value="{{ $provider->timeout_ms }}" min="500" max="60000"
                               class="mt-1 w-28 rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-500">Health</label>
                        <select name="health_status" class="mt-1 rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            @foreach (['healthy', 'degraded', 'down', 'unknown'] as $h)
                                <option value="{{ $h }}" @selected($provider->health_status === $h)>{{ $h }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-slate-800">Save</button>
                </form>
            </div>
        @endforeach
    </div>
@endsection

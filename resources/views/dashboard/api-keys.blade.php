@extends('layouts.dashboard')

@section('title', 'API Keys')

@section('content')
<div class="mx-auto max-w-5xl space-y-6">
    {{-- Copy-once banner --}}
    @if ($flash)
        <div x-data="{ copied: false }" class="rounded-2xl border border-amber-300 bg-amber-50 p-5 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="font-semibold text-amber-900">Copy your new API key now</h2>
                    <p class="text-sm text-amber-700">This is the only time the full key will be shown. We store only a SHA-256 hash.</p>
                    <div class="mt-3 flex items-center gap-2">
                        <code class="rounded-lg bg-white px-3 py-2 font-mono text-sm text-slate-800 ring-1 ring-amber-200 select-all">{{ $flash['raw'] }}</code>
                        <button @click="navigator.clipboard.writeText(@js($flash['raw'])); copied = true"
                                class="rounded-lg bg-amber-600 px-3 py-2 text-xs font-semibold text-white hover:bg-amber-500"
                                x-text="copied ? 'Copied ✓' : 'Copy'">Copy</button>
                    </div>
                </div>
                <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold uppercase tracking-wide text-amber-800">{{ $flash['type'] }}</span>
            </div>
        </div>
    @endif

    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-bold text-slate-900">API Keys</h1>
            <p class="text-sm text-slate-500">Keys authenticate your requests to the gateway. Test keys only hit sandbox providers.</p>
        </div>
    </div>

    {{-- Create form --}}
    <form method="POST" action="{{ route('dashboard.api-keys.store') }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        @csrf
        <h2 class="text-sm font-semibold text-slate-700">Create a new key</h2>
        <div class="mt-3 flex flex-col gap-3 sm:flex-row sm:items-end">
            <div class="flex-1">
                <label for="name" class="block text-xs font-medium uppercase tracking-wide text-slate-400">Key name</label>
                <input id="name" name="name" required maxlength="80" placeholder="e.g. Production backend"
                    class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            </div>
            <div>
                <label for="type" class="block text-xs font-medium uppercase tracking-wide text-slate-400">Type</label>
                <select id="type" name="type" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="test" @selected(old('type', 'test') === 'test')>Test (sandbox)</option>
                    <option value="live" @selected(old('type') === 'live')>Live</option>
                </select>
            </div>
            <button class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">
                Generate key
            </button>
        </div>
        @error('name')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
        @error('type')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
    </form>

    {{-- Keys table --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-medium uppercase tracking-wide text-slate-400">
                <tr>
                    <th class="px-5 py-3">Name</th>
                    <th class="px-5 py-3">Type</th>
                    <th class="px-5 py-3">Key</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3">Last used</th>
                    <th class="px-5 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($apiKeys as $key)
                    <tr class="{{ $key->isRevoked() ? 'opacity-50' : '' }}">
                        <td class="px-5 py-3.5 font-medium text-slate-800">{{ $key->name }}</td>
                        <td class="px-5 py-3.5">
                            <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $key->type->value === 'live' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                {{ strtoupper($key->type->value) }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 font-mono text-xs text-slate-500">{{ $key->key_prefix }}…</td>
                        <td class="px-5 py-3.5">
                            @if ($key->isRevoked())
                                <span class="text-rose-600">revoked</span>
                            @elseif ($key->expires_at?->isPast())
                                <span class="text-rose-600">expired</span>
                            @else
                                <span class="text-emerald-600">active</span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 text-slate-500">{{ $key->last_used_at?->diffForHumans() ?? 'never' }}</td>
                        <td class="px-5 py-3.5 text-right">
                            @unless ($key->isRevoked())
                                <form method="POST" action="{{ route('dashboard.api-keys.destroy', $key) }}" class="inline"
                                      onsubmit="return confirm('Revoke \"{{ $key->name }}\"? Requests using it will fail immediately.')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="text-xs font-semibold text-rose-600 hover:text-rose-500">Revoke</button>
                                </form>
                            @endunless
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-10 text-center text-slate-400">No API keys yet — create your first one above.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@extends('layouts.dashboard')

@section('title', 'API Keys')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">API Keys</h1>
            <p class="mt-1 text-sm text-slate-500">All customer keys — prefix only; raw keys are never stored (PRD §7.8).</p>
        </div>
        <a href="{{ route('admin.overview') }}" class="text-sm font-medium text-indigo-600 hover:underline">← Admin dashboard</a>
    </div>

    @if (session('status'))
        <div class="mb-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-700 ring-1 ring-inset ring-emerald-200">{{ session('status') }}</div>
    @endif

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-100 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-5 py-3">Key</th>
                    <th class="px-5 py-3">Organisation</th>
                    <th class="px-5 py-3">Type</th>
                    <th class="px-5 py-3">Last used</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3 text-right"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-50">
                @forelse ($keys as $key)
                    <tr>
                        <td class="px-5 py-3">
                            <code class="text-xs font-semibold text-slate-700">{{ $key->key_prefix }}…</code>
                            <div class="text-[11px] text-slate-400">created {{ $key->created_at?->format('d M Y') }}</div>
                        </td>
                        <td class="px-5 py-3 text-slate-700">{{ $key->organisation?->name ?? '—' }}</td>
                        <td class="px-5 py-3">
                            <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $key->type->value === 'live' ? 'bg-indigo-50 text-indigo-700' : 'bg-slate-100 text-slate-600' }}">{{ $key->type->value }}</span>
                        </td>
                        <td class="px-5 py-3 text-xs text-slate-500">{{ $key->last_used_at?->diffForHumans() ?? 'never' }}</td>
                        <td class="px-5 py-3">
                            @if ($key->revoked_at)
                                <span class="rounded-full bg-rose-50 px-2 py-0.5 text-xs font-semibold text-rose-700">revoked</span>
                            @elseif ($key->expires_at && $key->expires_at->isPast())
                                <span class="rounded-full bg-amber-50 px-2 py-0.5 text-xs font-semibold text-amber-700">expired</span>
                            @else
                                <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-semibold text-emerald-700">active</span>
                            @endif
                        </td>
                        <td class="px-5 py-3 text-right">
                            @unless ($key->revoked_at)
                                <form method="POST" action="{{ route('admin.api-keys.revoke', $key) }}"
                                      onsubmit="return confirm('Revoke this key? Requests will start failing immediately.')">
                                    @csrf
                                    <button class="text-xs font-semibold text-rose-600 hover:underline">Revoke</button>
                                </form>
                            @endunless
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-8 text-center text-sm text-slate-400">No API keys yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $keys->links() }}</div>
@endsection

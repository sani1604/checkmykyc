@extends('layouts.dashboard')

@section('title', 'Provider Credentials')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900">Credential vault — {{ $provider->name }}</h1>
        <p class="mt-1 text-sm text-slate-500">
            Decrypted view for super admins only. This access has been recorded in the audit log (PRD §11).
        </p>
    </div>

    <div class="mb-4 rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-800 ring-1 ring-inset ring-amber-200">
        🔒 Viewing raw credentials is audited with your user ID, IP and timestamp.
    </div>

    <div class="max-w-2xl overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-100 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr><th class="px-5 py-3">Header / field</th><th class="px-5 py-3">Value</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-50 font-mono text-xs">
                @forelse ($credentials as $field => $value)
                    <tr>
                        <td class="px-5 py-3 text-slate-600">{{ $field }}</td>
                        <td class="px-5 py-3 break-all text-slate-800">{{ $value }}</td>
                    </tr>
                @empty
                    <tr><td colspan="2" class="px-5 py-6 text-center text-slate-400">No credentials stored.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4 flex items-center gap-3">
        <a href="{{ route('admin.providers.index') }}" class="text-sm font-medium text-indigo-600 hover:underline">← Back to providers</a>
        <form method="POST" action="{{ route('admin.providers.test', $provider) }}">
            @csrf
            <button class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">⚡ Test connectivity</button>
        </form>
    </div>
@endsection

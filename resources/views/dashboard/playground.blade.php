@extends('layouts.dashboard')

@section('title', 'API Playground')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900">API Playground</h1>
        <p class="mt-1 text-sm text-slate-500">Run a real test-mode call through the gateway and inspect the JSON response (PRD §8.4).</p>
    </div>

    @if (! $hasTestKey)
        <div class="mb-4 rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-800 ring-1 ring-inset ring-amber-200">
            You need a test API key first —
            <a href="{{ route('dashboard.api-keys.index') }}" class="font-semibold underline">create one here</a>.
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-2">
        <form method="POST" action="{{ route('dashboard.playground.run') }}" class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            @csrf
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Request</h2>
                <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-semibold text-emerald-700">test mode</span>
            </div>

            <div class="mt-4">
                <label class="block text-sm font-medium text-slate-700">API</label>
                <select name="service" class="mt-1.5 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    @foreach ($services as $s)
                        <option value="{{ $s->slug }}" @selected(old('service', $defaultService) === $s->slug)>
                            {{ $s->name }} — {{ $s->endpoint }} (₹{{ rtrim(rtrim(number_format((float) $s->base_price, 2, '.', ''), '0'), '.') }})
                        </option>
                    @endforeach
                </select>
                <p class="mt-1.5 text-xs text-slate-500">
                    Only APIs wired to a live provider can be called here —
                    <a href="{{ route('dashboard.catalogue.index') }}" class="font-semibold text-indigo-600 hover:underline">see the full API Catalogue</a>
                    for the complete list.
                </p>
                @error('service')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div class="mt-4">
                <label class="block text-sm font-medium text-slate-700">JSON body</label>
                <textarea name="payload" rows="12" required
                          class="mt-1.5 block w-full rounded-lg border-slate-300 font-mono text-xs shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('payload', $prefill) }}</textarea>
                @error('payload')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div class="mt-4 flex items-center justify-between gap-3">
                <p class="text-xs text-slate-400">Billed at the listed price — auto-refunded when not billable.</p>
                <button {{ $hasTestKey ? '' : 'disabled' }}
                        class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 disabled:cursor-not-allowed disabled:opacity-50">
                    Send request
                </button>
            </div>
        </form>

        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Response</h2>
                @isset ($resultStatus)
                    <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $resultStatus === 200 && ($result['success'] ?? false) ? 'bg-emerald-50 text-emerald-700' : ($resultStatus < 400 ? 'bg-amber-50 text-amber-700' : 'bg-rose-50 text-rose-700') }}">
                        HTTP {{ $resultStatus }} · {{ $elapsedMs }} ms
                    </span>
                @endisset
            </div>

            @isset ($result)
                <pre class="mt-4 max-h-[32rem] overflow-auto rounded-lg bg-slate-900 p-4 text-xs leading-5 text-slate-100"><code>{{ json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</code></pre>
                <p class="mt-3 text-xs text-slate-400">request_id: {{ $result['request_id'] ?? '—' }} — quote it in support requests and transaction searches.</p>
            @else
                <div class="mt-4 rounded-lg border border-dashed border-slate-300 p-8 text-center text-sm text-slate-400">
                    Send a request to see the live gateway response here.
                </div>
            @endisset
        </div>
    </div>
@endsection

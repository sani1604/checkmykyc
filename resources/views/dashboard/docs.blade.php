@extends('layouts.dashboard')

@section('title', 'API Documentation')

@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">API Documentation</h1>
            <p class="mt-1 text-sm text-slate-500">One base URL, one key, every API — PRD §8.3.</p>
        </div>
        <a href="{{ route('dashboard.playground.index') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">
            Try in Playground →
        </a>
    </div>

    <div class="rounded-xl border border-slate-200 bg-slate-900 p-6 text-sm text-slate-100 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <span class="text-xs font-semibold uppercase tracking-widest text-slate-400">Base URL</span>
            <span class="rounded bg-slate-800 px-2 py-0.5 text-xs text-slate-300">POST · JSON · Idempotency-Key supported</span>
        </div>
        <code class="mt-2 block">https://api.checkyourkyc.in</code>
        <pre class="mt-4 overflow-x-auto rounded-lg bg-black/40 p-4 leading-6"><code>curl -X POST "https://api.checkyourkyc.in/v1/kyc/pan/verify" \
  -H "Authorization: Bearer cyk_test_..." \
  -H "Content-Type: application/json" \
  -H "Idempotency-Key: $(uuidgen)" \
  -d '{{ $examplePan }}'</code></pre>
    </div>

    <div class="mt-6 grid gap-4 lg:grid-cols-2">
        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Authentication</h2>
            <ul class="mt-3 space-y-2 text-sm leading-6 text-slate-600">
                <li>• Send <code class="rounded bg-slate-100 px-1">Authorization: Bearer cyk_test_…</code> or <code class="rounded bg-slate-100 px-1">X-Api-Key: cyk_…</code></li>
                <li>• Keys are per-organisation; test and live keys have separate rate limits</li>
                <li>• Raw key is shown once at creation — only its SHA-256 hash is stored</li>
                <li>• Optional <code class="rounded bg-slate-100 px-1">Idempotency-Key</code> header: replays never charge twice</li>
            </ul>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Response envelope</h2>
            <pre class="mt-3 overflow-x-auto rounded-lg bg-slate-900 p-4 text-xs leading-5 text-slate-100"><code>{
  "success": true,
  "request_id": "as_req_…",
  "data": { … },
  "meta": { "provider": "allsandbox", "api_version": "v1" }
}</code></pre>
            <p class="mt-3 text-sm text-slate-600">Business results (e.g. PAN invalid) return HTTP 200 with <code class="rounded bg-slate-100 px-1">success:false</code> and <code class="rounded bg-slate-100 px-1">error.code = BUSINESS_REJECTION</code>.</p>
        </div>
    </div>

    <div class="mt-6 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">HTTP status codes</h2>
        <div class="mt-3 grid gap-2 text-sm sm:grid-cols-2">
            @foreach ([
                '200' => 'Success or business rejection (see success flag)',
                '400' => 'Validation error — check error.message',
                '401' => 'Missing, invalid, revoked or expired API key',
                '402' => 'Insufficient wallet balance',
                '403' => 'Plan/permission, suspended org or IP not allowed',
                '429' => 'Rate limit exceeded — honour Retry-After',
                '502' => 'All providers unavailable (auto-refunded)',
            ] as $code => $meaning)
                <div class="flex gap-3 rounded-lg bg-slate-50 px-3 py-2">
                    <span class="w-10 font-mono font-semibold text-slate-800">{{ $code }}</span>
                    <span class="text-slate-600">{{ $meaning }}</span>
                </div>
            @endforeach
        </div>
    </div>

    @foreach ($categories as $category)
        <div class="mt-8">
            <h2 class="text-lg font-bold text-slate-900">{{ $category->name }}</h2>
            @if ($category->description)
                <p class="mt-1 text-sm text-slate-500">{{ $category->description }}</p>
            @endif
            <div class="mt-3 space-y-3">
                @foreach ($category->services as $service)
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <span class="text-xs font-semibold uppercase tracking-wide text-indigo-600">{{ $service->method }}</span>
                                <code class="ml-2 text-sm font-semibold text-slate-800">{{ $service->endpoint }}</code>
                            </div>
                            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">₹{{ rtrim(rtrim(number_format((float) $service->base_price, 2, '.', ''), '0'), '.') }}/call</span>
                        </div>
                        @if ($service->documentation)
                            <div class="mt-3 text-sm leading-6 text-slate-600">{!! nl2br(e($service->documentation)) !!}</div>
                        @endif
                        @if (!empty($service->request_schema))
                            <details class="mt-3">
                                <summary class="cursor-pointer text-sm font-medium text-indigo-600">Request schema</summary>
                                <pre class="mt-2 overflow-x-auto rounded-lg bg-slate-900 p-3 text-xs text-slate-100">{{ json_encode($service->request_schema, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                            </details>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach
@endsection

@extends('layouts.app')

@section('title', 'API Documentation')

@section('content')
<div class="mx-auto max-w-4xl px-4 py-14 sm:px-6">
    <div class="text-center">
        <h1 class="text-4xl font-bold tracking-tight text-slate-900">API Documentation</h1>
        <p class="mt-4 text-lg text-slate-600">One unified API for KYC, GST and business verification.</p>
        <div class="mt-6 flex justify-center gap-3">
            <a href="{{ route('register') }}" class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">Get your API key</a>
            <a href="{{ route('pricing') }}" class="rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Pricing</a>
        </div>
    </div>

    <div class="mt-12 space-y-8">
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-lg font-bold text-slate-900">1. Authenticate</h2>
            <p class="mt-2 text-sm leading-6 text-slate-600">
                Every request carries your key — issued as <code class="rounded bg-slate-100 px-1">cyk_test_…</code>
                (test mode) or <code class="rounded bg-slate-100 px-1">cyk_live_…</code> (live). Send it as a Bearer
                token or an <code class="rounded bg-slate-100 px-1">X-Api-Key</code> header. Only the SHA-256 hash of
                your key is stored; the raw key is shown once.
            </p>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-lg font-bold text-slate-900">2. Make a call</h2>
            <pre class="mt-3 overflow-x-auto rounded-lg bg-slate-900 p-4 text-xs leading-5 text-slate-100"><code>curl -X POST "https://api.checkyourkyc.in/v1/kyc/pan/verify" \
  -H "Authorization: Bearer cyk_test_..." \
  -H "Content-Type: application/json" \
  -H "Idempotency-Key: $(uuidgen)" \
  -d '{
    "pan": "ABCDE1234F",
    "name_as_per_pan": "ASHUTOSH SINGH",
    "date_of_birth": "30/12/1995",
    "consent": true,
    "reason": "For onboarding customers"
  }'</code></pre>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-lg font-bold text-slate-900">3. Read the envelope</h2>
            <pre class="mt-3 overflow-x-auto rounded-lg bg-slate-900 p-4 text-xs leading-5 text-slate-100"><code>{
  "success": true,
  "request_id": "as_req_550e8400-e29b-41d4-a716-446655440000",
  "data": {
    "pan": "ABCDE1234F",
    "status": "valid",
    "status_code": "E",
    "name_as_per_pan_match": true,
    "date_of_birth_match": true,
    "aadhaar_seeding_status": "linked"
  },
  "meta": { "provider": "allsandbox", "api_version": "v1" }
}</code></pre>
            <p class="mt-3 text-sm leading-6 text-slate-600">
                Failures come in two flavours: <strong>business rejections</strong> (the verification itself failed —
                HTTP 200, <code class="rounded bg-slate-100 px-1">success:false</code>,
                <code class="rounded bg-slate-100 px-1">error.code: BUSINESS_REJECTION</code>) and
                <strong>transport errors</strong> (400/401/402/403/429/502 — see the error table).
            </p>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-lg font-bold text-slate-900">4. Rely on idempotency</h2>
            <p class="mt-2 text-sm leading-6 text-slate-600">
                Send an <code class="rounded bg-slate-100 px-1">Idempotency-Key</code> header with any non-idempotent
                request. Retrying with the same key replays the original response (marked
                <code class="rounded bg-slate-100 px-1">X-Idempotent-Replay: true</code>) and <strong>never charges twice</strong>.
            </p>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-lg font-bold text-slate-900">Error codes</h2>
            <div class="mt-3 grid gap-2 text-sm sm:grid-cols-2">
                @foreach ([
                    '400 VALIDATION_ERROR' => 'Bad input — see error.message',
                    '401 UNAUTHORIZED' => 'Missing / invalid / revoked / expired key',
                    '402 INSUFFICIENT_BALANCE' => 'Top up your wallet',
                    '403 PERMISSION' => 'Category not in your plan, org suspended, or IP blocked',
                    '429 RATE_LIMITED' => 'Per-minute limit hit — retry after the Retry-After header',
                    '502 PROVIDER_ERROR' => 'All providers down — you are refunded automatically',
                ] as $code => $meaning)
                    <div class="flex gap-3 rounded-lg bg-slate-50 px-3 py-2">
                        <span class="font-mono font-semibold text-slate-800">{{ $code }}</span>
                    </div>
                    <p class="text-slate-600">{{ $meaning }}</p>
                @endforeach
            </div>
        </section>

        <section class="rounded-2xl border border-indigo-100 bg-indigo-50 p-6">
            <h2 class="text-lg font-bold text-indigo-900">Sandbox &amp; Postman</h2>
            <p class="mt-2 text-sm leading-6 text-indigo-800">
                Test keys run against sandbox providers at the same low prices — perfect for integration testing.
                After signing in, the <a href="{{ route('login') }}" class="font-semibold underline">dashboard</a>
                has a live API Playground, full endpoint reference and your transaction ledger.
            </p>
        </section>
    </div>
</div>
@endsection

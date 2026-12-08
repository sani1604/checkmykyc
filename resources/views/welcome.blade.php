@extends('layouts.app')

@section('title', 'Home')

@section('content')
<div class="relative overflow-hidden">
    <div class="mx-auto max-w-6xl px-4 pb-16 pt-20 sm:px-6 sm:pt-28">
        <div class="max-w-3xl">
            <span class="inline-flex items-center gap-2 rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700 ring-1 ring-inset ring-indigo-200">
                ₹500 trial = 100 checks / 30 days
            </span>
            <h1 class="mt-6 text-4xl font-bold tracking-tight text-slate-900 sm:text-6xl">
                Verification, <span class="text-indigo-600">simplified</span>.
            </h1>
            <p class="mt-6 text-lg leading-8 text-slate-600">
                One unified API and one API key for KYC, GST and business verification across India.
                We route your requests to multiple providers behind the scenes — with failover,
                transparent pricing and full analytics.
            </p>
            <div class="mt-10 flex items-center gap-4">
                <a href="{{ route('register') }}" class="rounded-lg bg-indigo-600 px-6 py-3 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">
                    Start your free trial
                </a>
                <a href="{{ route('login') }}" class="rounded-lg px-6 py-3 text-sm font-semibold text-slate-700 ring-1 ring-inset ring-slate-300 hover:bg-slate-100">
                    Sign in
                </a>
            </div>
        </div>
    </div>
</div>

<div class="mx-auto max-w-6xl px-4 pb-20 sm:px-6">
    <div class="grid gap-6 sm:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="text-indigo-600">🔐</div>
            <h3 class="mt-3 font-semibold text-slate-900">One key, many providers</h3>
            <p class="mt-2 text-sm leading-6 text-slate-600">Integrate once. We handle provider selection, failover and response normalisation for you.</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="text-indigo-600">₹</div>
            <h3 class="mt-3 font-semibold text-slate-900">Transparent pricing</h3>
            <p class="mt-2 text-sm leading-6 text-slate-600">Every API has its own per-call price. Pay from your wallet — only for what you use.</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="text-indigo-600">⚡</div>
            <h3 class="mt-3 font-semibold text-slate-900">Built for developers</h3>
            <p class="mt-2 text-sm leading-6 text-slate-600">Test keys, playground, signed webhooks and clear docs. Go live in minutes.</p>
        </div>
    </div>

    <div class="mt-12 rounded-2xl bg-slate-900 p-8 text-slate-100">
        <div class="text-xs uppercase tracking-widest text-slate-400">Try it</div>
        <pre class="mt-3 overflow-x-auto text-sm leading-6"><code>curl -X POST https://api.checkyourkyc.in/v1/kyc/pan/verify \
  -H "Authorization: Bearer cyk_test_..." \
  -H "Content-Type: application/json" \
  -d '{"pan":"ABCDE1234F","consent":true}'</code></pre>
    </div>
</div>
@endsection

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
            <div class="mt-10 flex flex-wrap items-center gap-4">
                <a href="{{ route('register') }}" class="rounded-lg bg-indigo-600 px-6 py-3 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">
                    Start your free trial
                </a>
                <a href="{{ route('login') }}" class="rounded-lg px-6 py-3 text-sm font-semibold text-slate-700 ring-1 ring-inset ring-slate-300 hover:bg-slate-50">
                    Sign in
                </a>
                <a href="{{ route('docs.public') }}" class="text-sm font-semibold text-indigo-600 hover:underline">
                    Read the docs →
                </a>
            </div>
        </div>
    </div>
</div>

<div class="mx-auto max-w-6xl px-4 pb-20 sm:px-6">
    <div class="grid gap-6 sm:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-indigo-50 text-lg">🔑</div>
            <h3 class="mt-3 font-semibold text-slate-900">One key, every API</h3>
            <p class="mt-2 text-sm leading-6 text-slate-600">
                PAN, GSTIN, company and more behind a single endpoint. Test and live keys with separate rate limits.
            </p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-emerald-50 text-lg">⚡</div>
            <h3 class="mt-3 font-semibold text-slate-900">Automatic failover</h3>
            <p class="mt-2 text-sm leading-6 text-slate-600">
                If a provider times out, we retry the next one — you only see one clean response, and technical
                failures are refunded automatically.
            </p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-amber-50 text-lg">₹</div>
            <h3 class="mt-3 font-semibold text-slate-900">Pay per call</h3>
            <p class="mt-2 text-sm leading-6 text-slate-600">
                Prepaid wallet, transparent per-API prices, instant ledger. Every charge is idempotent —
                retries never bill you twice.
            </p>
        </div>
    </div>

    <div class="mt-12 rounded-2xl bg-slate-900 p-8 text-slate-100">
        <p class="text-xs uppercase tracking-widest text-slate-400">Try it in one request</p>
        <pre class="mt-3 overflow-x-auto text-sm leading-6"><code>curl -X POST "https://api.checkyourkyc.in/v1/kyc/pan/verify" \
  -H "Authorization: Bearer cyk_test_..." \
  -H "Content-Type: application/json" \
  -d '{"pan":"ABCDE1234F","name_as_per_pan":"ASHUTOSH SINGH",
       "date_of_birth":"30/12/1995","consent":true}'</code></pre>
        <div class="mt-5 flex flex-wrap gap-3">
            <a href="{{ route('register') }}" class="rounded-lg bg-white px-5 py-2.5 text-sm font-semibold text-slate-900 hover:bg-slate-100">
                Get your API key
            </a>
            <a href="{{ route('pricing') }}" class="rounded-lg px-5 py-2.5 text-sm font-semibold text-slate-200 ring-1 ring-inset ring-slate-600 hover:bg-slate-800">
                See pricing
            </a>
        </div>
    </div>

    <div class="mt-12">
        <h2 class="text-center text-sm font-semibold uppercase tracking-widest text-slate-400">Verification APIs</h2>
        <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([
                ['PAN Verify', 'Name & DOB match + Aadhaar seeding status'],
                ['GSTIN Verify', 'GST registration status and details'],
                ['Company / CIN', 'MCA incorporation status'],
                ['Driving Licence', 'RTO record verification'],
            ] as [$name, $desc])
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="font-semibold text-slate-900">{{ $name }}</p>
                    <p class="mt-1.5 text-sm leading-6 text-slate-500">{{ $desc }}</p>
                </div>
            @endforeach
        </div>
    </div>

    <div class="mt-14 rounded-2xl border border-indigo-100 bg-indigo-50 p-8 text-center">
        <h2 class="text-xl font-bold text-indigo-900">Start verifying in minutes</h2>
        <p class="mt-2 text-sm text-indigo-700">
            Sign up, get ₹500 trial credit (100 checks) and call your first API from the Playground.
        </p>
        <a href="{{ route('register') }}" class="mt-5 inline-block rounded-lg bg-indigo-600 px-6 py-3 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">
            Create your free account →
        </a>
    </div>
</div>
@endsection

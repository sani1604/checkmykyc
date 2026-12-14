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
                Onboard clients through <span class="text-indigo-600">KYC</span>, in minutes.
            </h1>
            <p class="mt-6 text-lg leading-8 text-slate-600">
                A guided five-step flow takes your client from business details to verified KYC —
                directors, documents, consent and review in one place. Plus one unified API for
                PAN, GST and business verification across India.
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

<div class="mx-auto max-w-6xl px-4 pb-6 sm:px-6">
    {{-- The onboarding journey — centerpiece --}}
    <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 bg-gradient-to-r from-indigo-50 via-white to-violet-50 px-6 py-5 sm:px-8">
            <p class="text-xs font-bold uppercase tracking-widest text-indigo-600">Client KYC onboarding</p>
            <h2 class="mt-1 text-xl font-bold text-slate-900">One guided flow — from details to verified</h2>
        </div>
        <ol class="grid divide-x divide-slate-100 sm:grid-cols-5">
            @php
                $journey = [
                    ['n' => '1', 't' => 'Business details', 'd' => 'Entity type, PAN, GSTIN, address and contact.'],
                    ['n' => '2', 't' => 'Directors & partners', 'd' => 'Everyone on record, with PAN, DOB and shareholding.'],
                    ['n' => '3', 't' => 'Documents', 'd' => 'PAN, incorporation, address proof, bank statement.'],
                    ['n' => '4', 't' => 'Consent', 'd' => 'Legally valid digital consent and declaration.'],
                    ['n' => '5', 't' => 'Review & status', 'd' => 'Our team verifies within 1 business day — track live.'],
                ];
            @endphp
            @foreach ($journey as $step)
                <li class="px-5 py-6">
                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-indigo-600 text-sm font-bold text-white">{{ $step['n'] }}</span>
                    <h3 class="mt-3 text-sm font-bold text-slate-900">{{ $step['t'] }}</h3>
                    <p class="mt-1 text-xs leading-5 text-slate-500">{{ $step['d'] }}</p>
                </li>
            @endforeach
        </ol>
        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 bg-slate-50/60 px-6 py-4 sm:px-8">
            <p class="text-sm text-slate-600">Drafts autosave — come back anytime. Queries come back inline with your response.</p>
            <a href="{{ route('register') }}" class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">
                Start your first onboarding →
            </a>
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

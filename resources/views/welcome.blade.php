@extends('layouts.app')

@section('title', 'Home')

@section('content')
{{-- Hero --}}
<div class="relative overflow-hidden bg-gradient-to-b from-indigo-50/70 via-slate-50 to-slate-50">
    <div class="pointer-events-none absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-indigo-300 to-transparent"></div>
    <div class="mx-auto grid max-w-6xl gap-12 px-4 pb-16 pt-16 sm:px-6 lg:grid-cols-2 lg:items-center lg:gap-8 lg:pb-24 lg:pt-24">
        <div>
            <span class="inline-flex items-center gap-2 rounded-full bg-white px-3.5 py-1.5 text-xs font-semibold text-indigo-700 ring-1 ring-inset ring-indigo-200 shadow-sm">
                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                ₹500 trial = 100 checks / 30 days · no card required
            </span>
            <h1 class="mt-6 text-4xl font-bold tracking-tight text-slate-900 sm:text-5xl lg:text-6xl">
                Onboard clients through
                <span class="bg-gradient-to-r from-indigo-600 to-violet-600 bg-clip-text text-transparent">KYC</span>,
                in minutes.
            </h1>
            <p class="mt-6 max-w-xl text-lg leading-8 text-slate-600">
                A guided five-step flow takes your client from business details to verified KYC —
                directors, documents, consent and review in one place. Plus a single unified API for
                PAN, GST and business verification across India.
            </p>
            <div class="mt-9 flex flex-wrap items-center gap-4">
                <a href="{{ route('register') }}" class="rounded-xl bg-indigo-600 px-6 py-3.5 text-sm font-bold text-white shadow-lg shadow-indigo-200 transition hover:bg-indigo-500">
                    Start your free trial →
                </a>
                <a href="{{ route('docs.public') }}" class="rounded-xl bg-white px-6 py-3.5 text-sm font-bold text-slate-700 ring-1 ring-inset ring-slate-300 transition hover:bg-slate-50">
                    View API docs
                </a>
            </div>
            <dl class="mt-10 grid max-w-md grid-cols-3 gap-6 border-t border-slate-200 pt-6">
                <div>
                    <dt class="text-2xl font-bold text-slate-900">20+</dt>
                    <dd class="mt-0.5 text-xs font-medium text-slate-500">verification APIs</dd>
                </div>
                <div>
                    <dt class="text-2xl font-bold text-slate-900">1 day</dt>
                    <dd class="mt-0.5 text-xs font-medium text-slate-500">KYC review SLA</dd>
                </div>
                <div>
                    <dt class="text-2xl font-bold text-slate-900">99.9%</dt>
                    <dd class="mt-0.5 text-xs font-medium text-slate-500">uptime target</dd>
                </div>
            </dl>
        </div>

        {{-- Code preview --}}
        <div class="relative">
            <div class="absolute -inset-4 rounded-3xl bg-gradient-to-br from-indigo-200/40 via-transparent to-violet-200/40 blur-2xl"></div>
            <div class="relative overflow-hidden rounded-2xl bg-slate-900 shadow-2xl ring-1 ring-slate-800">
                <div class="flex items-center justify-between border-b border-slate-800 px-5 py-3">
                    <div class="flex gap-1.5">
                        <span class="h-2.5 w-2.5 rounded-full bg-rose-400/80"></span>
                        <span class="h-2.5 w-2.5 rounded-full bg-amber-400/80"></span>
                        <span class="h-2.5 w-2.5 rounded-full bg-emerald-400/80"></span>
                    </div>
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">POST /v1/kyc/pan/verify</span>
                </div>
                <pre class="overflow-x-auto px-5 py-4 text-[13px] leading-6"><code class="text-slate-300"><span class="text-slate-500">curl -X POST</span> "https://api.checkyourkyc.in/v1/kyc/pan/verify" \
  <span class="text-emerald-400">-H</span> "Authorization: Bearer cyk_test_..." \
  <span class="text-emerald-400">-H</span> "Idempotency-Key: ord_1042" \
  <span class="text-emerald-400">-H</span> "Content-Type: application/json" \
  <span class="text-emerald-400">-d</span> '{"pan":"GUCPS1726M",
       "name_as_per_pan":"ASHUTOSH SINGH",
       "date_of_birth":"30/12/1995","consent":true}'</code></pre>
                <div class="border-t border-slate-800 bg-slate-950/60 px-5 py-4">
                    <p class="mb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-500">200 OK · response</p>
                    <pre class="overflow-x-auto text-[13px] leading-6"><code class="text-slate-300">{
  <span class="text-sky-400">"success"</span>: <span class="text-amber-300">true</span>,
  <span class="text-sky-400">"request_id"</span>: <span class="text-emerald-400">"as_req_9f3c…"</span>,
  <span class="text-sky-400">"data"</span>: {
    <span class="text-sky-400">"pan"</span>: <span class="text-emerald-400">"GUCPS1726M"</span>,
    <span class="text-sky-400">"status"</span>: <span class="text-emerald-400">"valid"</span>,
    <span class="text-sky-400">"name_match"</span>: <span class="text-amber-300">true</span>
  }
}</code></pre>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Trust strip --}}
<div class="border-y border-slate-200 bg-white">
    <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-4 py-5 sm:px-6">
        <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Built for</p>
        <div class="flex flex-wrap gap-2.5 text-xs font-semibold text-slate-600">
            <span class="rounded-full bg-slate-100 px-3.5 py-1.5">Lenders & NBFCs</span>
            <span class="rounded-full bg-slate-100 px-3.5 py-1.5">Marketplaces</span>
            <span class="rounded-full bg-slate-100 px-3.5 py-1.5">Fintechs</span>
            <span class="rounded-full bg-slate-100 px-3.5 py-1.5">SaaS platforms</span>
            <span class="rounded-full bg-slate-100 px-3.5 py-1.5">Accountants & CAs</span>
        </div>
    </div>
</div>

{{-- Features --}}
<div id="features" class="mx-auto max-w-6xl scroll-mt-20 px-4 py-16 sm:px-6 lg:py-24">
    <div class="mx-auto max-w-2xl text-center">
        <p class="text-xs font-bold uppercase tracking-widest text-indigo-600">Why CheckYourKYC</p>
        <h2 class="mt-3 text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">Everything verification, one platform</h2>
        <p class="mt-4 text-lg text-slate-600">Stop stitching together providers. One key, one wallet, one dashboard — with failover built in.</p>
    </div>

    <div class="mt-14 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
        @php
            $features = [
                ['icon' => '🔑', 'tone' => 'indigo', 'title' => 'One key, every API', 'body' => 'PAN, GSTIN, CIN, bank account and20+ more behind a single endpoint. Test and live keys with separate rate limits.'],
                ['icon' => '⚡', 'tone' => 'amber', 'title' => 'Automatic failover', 'body' => 'If a provider times out, we retry the next one. You see one clean response — technical failures are refunded automatically.'],
                ['icon' => '🪪', 'tone' => 'violet', 'title' => 'Guided client onboarding', 'body' => 'Take clients from business details to verified KYC in five steps, with documents, consent and a live status timeline.'],
                ['icon' => '🡒', 'tone' => 'sky', 'title' => 'Signed webhooks', 'body' => 'HMAC-SHA256 signed event payloads for transaction results, wallet alerts and onboarding status changes.'],
                ['icon' => '📈', 'tone' => 'emerald', 'title' => 'Usage analytics', 'body' => 'Requests, success rates, latency and spend by API — plus an invoice-style transaction log with CSV export.'],
                ['icon' => '🛡️', 'tone' => 'rose', 'title' => 'Audit-grade security', 'body' => 'Role-based access, IP-restricted keys, redacted logs, full audit trail on every money and state change.'],
            ];
            $tones = [
                'indigo' => 'bg-indigo-50 text-indigo-600',
                'amber' => 'bg-amber-50 text-amber-600',
                'violet' => 'bg-violet-50 text-violet-600',
                'sky' => 'bg-sky-50 text-sky-600',
                'emerald' => 'bg-emerald-50 text-emerald-600',
                'rose' => 'bg-rose-50 text-rose-600',
            ];
        @endphp
        @foreach ($features as $f)
            <div class="group rounded-2xl border border-slate-200 bg-white p-6 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                <span class="flex h-11 w-11 items-center justify-center rounded-xl text-xl {{ $tones[$f['tone']] }}">{{ $f['icon'] }}</span>
                <h3 class="mt-4 font-semibold text-slate-900">{{ $f['title'] }}</h3>
                <p class="mt-2 text-sm leading-6 text-slate-600">{{ $f['body'] }}</p>
            </div>
        @endforeach
    </div>
</div>

{{-- Client onboarding journey --}}
<div id="journey" class="scroll-mt-20 border-y border-slate-200 bg-gradient-to-b from-white to-indigo-50/40 py-16 lg:py-24">
    <div class="mx-auto max-w-6xl px-4 sm:px-6">
        <div class="mx-auto max-w-2xl text-center">
            <p class="text-xs font-bold uppercase tracking-widest text-indigo-600">Client KYC onboarding</p>
            <h2 class="mt-3 text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">One guided flow — from details to verified</h2>
            <p class="mt-4 text-lg text-slate-600">Your client's whole KYC journey, tracked end to end. Drafts autosave; queries come back inline.</p>
        </div>

        <div class="mt-12 overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
            <ol class="grid divide-y divide-slate-100 sm:grid-cols-5 sm:divide-x sm:divide-y-0">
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
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 bg-slate-50/70 px-6 py-4 sm:px-8">
                <p class="text-sm text-slate-600">Statuses: draft → submitted → in review → verified. Every step is on the timeline.</p>
                <a href="{{ route('register') }}" class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">
                    Start your first onboarding →
                </a>
            </div>
        </div>
    </div>
</div>

{{-- API showcase --}}
<div class="mx-auto max-w-6xl px-4 py-16 sm:px-6 lg:py-24">
    <div class="grid gap-12 lg:grid-cols-2 lg:items-center">
        <div>
            <p class="text-xs font-bold uppercase tracking-widest text-indigo-600">Developer first</p>
            <h2 class="mt-3 text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">One API for every verification</h2>
            <p class="mt-4 text-lg leading-8 text-slate-600">
                Authenticate with a bearer key, post JSON, get a unified response. Idempotency keys make
                retries safe, webhooks push results to you, and the playground tests it all with zero code.
            </p>
            <ul class="mt-8 space-y-3.5">
                @foreach ([
                    'KYC & identity — PAN, Aadhaar-authorised, DL, vehicle RC, Udyam',
                    'Business — company/CIN, GST search, bank account, IFSC, MSME',
                    'Tax & compliance — GST returns, e-invoice IRN, TDS, ITR status',
                    'Communication — transactional SMS, email and WhatsApp',
                ] as $line)
                    <li class="flex items-start gap-3 text-sm font-medium text-slate-700">
                        <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-[11px] font-bold text-emerald-600">✓</span>
                        {{ $line }}
                    </li>
                @endforeach
            </ul>
            <div class="mt-9 flex flex-wrap gap-3">
                <a href="{{ route('docs.public') }}" class="rounded-xl bg-slate-900 px-5 py-3 text-sm font-bold text-white hover:bg-slate-800">Read the docs →</a>
                <a href="{{ route('register') }}" class="rounded-xl bg-white px-5 py-3 text-sm font-bold text-slate-700 ring-1 ring-inset ring-slate-300 hover:bg-slate-50">Get a test key</a>
            </div>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 bg-slate-50 px-5 py-3 text-xs font-bold uppercase tracking-wider text-slate-500">
                Unified response shape
            </div>
            <pre class="overflow-x-auto px-5 py-4 text-[13px] leading-6"><code>{
  <span class="text-sky-600">"success"</span>: <span class="text-amber-600">true</span>,
  <span class="text-sky-600">"request_id"</span>: <span class="text-emerald-600">"as_req_…"</span>,
  <span class="text-sky-600">"data"</span>: { … },
  <span class="text-sky-600">"billing"</span>: {
    <span class="text-sky-600">"charged"</span>: <span class="text-amber-600">true</span>,
    <span class="text-sky-600">"amount"</span>: <span class="text-emerald-600">5.00</span>,
    <span class="text-sky-600">"currency"</span>: <span class="text-emerald-600">"INR"</span>
  }
}</code></pre>
            <div class="grid grid-cols-3 divide-x divide-slate-100 border-t border-slate-100 text-center text-xs">
                <div class="px-3 py-3.5">
                    <p class="font-bold text-slate-900">HMAC</p>
                    <p class="mt-0.5 text-slate-500">signed webhooks</p>
                </div>
                <div class="px-3 py-3.5">
                    <p class="font-bold text-slate-900">200/4xx</p>
                    <p class="mt-0.5 text-slate-500">business results in body</p>
                </div>
                <div class="px-3 py-3.5">
                    <p class="font-bold text-slate-900">INR</p>
                    <p class="mt-0.5 text-slate-500">per-call pricing</p>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- How it works --}}
<div class="border-y border-slate-200 bg-white py-16 lg:py-24">
    <div class="mx-auto max-w-6xl px-4 sm:px-6">
        <div class="mx-auto max-w-2xl text-center">
            <p class="text-xs font-bold uppercase tracking-widest text-indigo-600">Get started</p>
            <h2 class="mt-3 text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">Live in three steps</h2>
        </div>
        <ol class="mt-12 grid gap-8 sm:grid-cols-3">
            @foreach ([
                ['n' => '01', 't' => 'Create your account', 'd' => 'Sign up and get a ₹500 trial wallet with100 checks, valid30 days — no card needed.', 'cta' => ['Start free trial', route('register')]],
                ['n' => '02', 't' => 'Integrate or onboard', 'd' => 'Call the API with your test key, or walk a client through the five-step KYC onboarding flow.', 'cta' => ['See the API docs', route('docs.public')]],
                ['n' => '03', 't' => 'Go live', 'd' => 'Top up the wallet, switch to a live key, and subscribe webhooks for results and balance alerts.', 'cta' => ['View pricing', route('pricing')]],
            ] as $step)
                <li class="relative rounded-2xl border border-slate-200 bg-slate-50/60 p-6">
                    <span class="text-3xl font-black text-indigo-200">{{ $step['n'] }}</span>
                    <h3 class="mt-3 font-semibold text-slate-900">{{ $step['t'] }}</h3>
                    <p class="mt-2 text-sm leading-6 text-slate-600">{{ $step['d'] }}</p>
                    <a href="{{ $step['cta'][1] }}" class="mt-4 inline-block text-sm font-bold text-indigo-600 hover:text-indigo-500">{{ $step['cta'][0] }} →</a>
                </li>
            @endforeach
        </ol>
    </div>
</div>

{{-- Pricing preview --}}
<div class="mx-auto max-w-6xl px-4 py-16 sm:px-6 lg:py-24">
    <div class="mx-auto max-w-2xl text-center">
        <p class="text-xs font-bold uppercase tracking-widest text-indigo-600">Pricing</p>
        <h2 class="mt-3 text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">Start at ₹500. Pay per call.</h2>
        <p class="mt-4 text-lg text-slate-600">Transparent per-API prices in rupees. No subscriptions, no seats, no hidden markup — every charge is idempotent.</p>
    </div>

    <div class="mt-12 grid gap-6 sm:grid-cols-3">
        <div class="rounded-2xl border-2 border-indigo-600 bg-white p-6 shadow-lg shadow-indigo-100">
            <p class="text-xs font-bold uppercase tracking-wider text-indigo-600">Trial</p>
            <p class="mt-3 text-4xl font-black text-slate-900">₹500</p>
            <p class="mt-1 text-sm text-slate-500">one-time credit · 100 checks · 30 days</p>
            <ul class="mt-5 space-y-2.5 text-sm text-slate-600">
                <li>✓ All KYC APIs in test mode</li>
                <li>✓ Client onboarding flow</li>
                <li>✓ Full dashboard & analytics</li>
                <li>✓ Email support</li>
            </ul>
            <a href="{{ route('register') }}" class="mt-6 block rounded-xl bg-indigo-600 px-4 py-3 text-center text-sm font-bold text-white hover:bg-indigo-500">Start free trial</a>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Pay as you go</p>
            <p class="mt-3 text-4xl font-black text-slate-900">per call</p>
            <p class="mt-1 text-sm text-slate-500">from ₹0.15 — top up anytime</p>
            <ul class="mt-5 space-y-2.5 text-sm text-slate-600">
                <li>✓ PAN ₹5 · GSTIN ₹8 · GST search ₹10</li>
                <li>✓ Live keys with IP restriction</li>
                <li>✓ Webhooks + CSV exports</li>
                <li>✓ Automatic failover included</li>
            </ul>
            <a href="{{ route('pricing') }}" class="mt-6 block rounded-xl border border-slate-300 px-4 py-3 text-center text-sm font-bold text-slate-700 hover:bg-slate-50">See all prices</a>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Enterprise</p>
            <p class="mt-3 text-4xl font-black text-slate-900">Custom</p>
            <p class="mt-1 text-sm text-slate-500">volume pricing · dedicated routes</p>
            <ul class="mt-5 space-y-2.5 text-sm text-slate-600">
                <li>✓ Priority routing & higher limits</li>
                <li>✓ Custom SLAs</li>
                <li>✓ Invoice billing (GST)</li>
                <li>✓ Onboarding for your clients at scale</li>
            </ul>
            <a href="mailto:support@checkyourkyc.in" class="mt-6 block rounded-xl border border-slate-300 px-4 py-3 text-center text-sm font-bold text-slate-700 hover:bg-slate-50">Talk to us</a>
        </div>
    </div>
</div>

{{-- FAQ --}}
<div class="border-t border-slate-200 bg-white py-16 lg:py-20">
    <div class="mx-auto max-w-3xl px-4 sm:px-6">
        <h2 class="text-center text-3xl font-bold tracking-tight text-slate-900">Frequently asked questions</h2>
        <div class="mt-10 divide-y divide-slate-200" x-data="{ open: null }">
            @foreach ([
                ['q' => 'What do I get with the ₹500 trial?', 'a' => '₹500 wallet credit = about100 checks, valid for30 days. It works against every KYC API in test mode, including the client onboarding flow. No card required to start.'],
                ['q' => 'How does client onboarding work?', 'a' => 'You create an application for your client, walk through five steps — business details, directors & partners, documents, consent and review — then submit. Our team verifies within one business day and you track the status live, including any queries.'],
                ['q' => 'What happens when a provider fails?', 'a' => 'We automatically retry the next provider in the routing order. Technical failures (timeouts,5xx) are refunded to your wallet automatically — you only pay for successful or business-rejection results.'],
                ['q' => 'Are webhooks really signed?', 'a' => 'Yes. Every payload carries an HMAC-SHA256 signature header computed from your endpoint secret, so you can verify authenticity before processing. You can test-fire events from the dashboard.'],
                ['q' => 'Which payment methods are supported for top-ups?', 'a' => 'UPI, Razorpay and NEFT/RTGS transfers. Every top-up is recorded in the wallet ledger with an audit trail.'],
            ] as $i => $faq)
                <div>
                    <button type="button" @click="open = open === {{ $i }} ? null : {{ $i }}"
                            class="flex w-full items-center justify-between gap-4 py-5 text-left">
                        <span class="font-semibold text-slate-900">{{ $faq['q'] }}</span>
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-slate-100 text-slate-500 transition"
                              :class="open === {{ $i }} && 'rotate-45 bg-indigo-100 text-indigo-600'">+</span>
                    </button>
                    <p x-show="open === {{ $i }}" x-cloak class="pb-5 text-sm leading-6 text-slate-600">{{ $faq['a'] }}</p>
                </div>
            @endforeach
        </div>
    </div>
</div>

{{-- Final CTA --}}
<div class="bg-gradient-to-r from-indigo-600 via-indigo-500 to-violet-600 py-16">
    <div class="mx-auto max-w-4xl px-4 text-center sm:px-6">
        <h2 class="text-3xl font-bold tracking-tight text-white sm:text-4xl">Ready to verify your first client?</h2>
        <p class="mx-auto mt-4 max-w-2xl text-lg text-indigo-100">
            Create an account, take the ₹500 trial, and run your first verification in the next five minutes.
        </p>
        <div class="mt-8 flex flex-wrap justify-center gap-4">
            <a href="{{ route('register') }}" class="rounded-xl bg-white px-7 py-3.5 text-sm font-bold text-indigo-700 shadow-lg transition hover:bg-indigo-50">
                Start your free trial →
            </a>
            <a href="mailto:support@checkyourkyc.in" class="rounded-xl px-7 py-3.5 text-sm font-bold text-white ring-1 ring-inset ring-white/40 transition hover:bg-white/10">
                Talk to support
            </a>
        </div>
    </div>
</div>
@endsection

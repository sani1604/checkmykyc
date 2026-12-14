@extends('layouts.app')

@section('title', 'API Documentation')

@section('content')
<div class="mx-auto max-w-6xl px-4 py-12 sm:px-6">
    <div class="grid gap-10 lg:grid-cols-[260px,1fr]">
        {{-- Side nav --}}
        <aside class="hidden lg:block">
            <div class="sticky top-24 space-y-6 text-sm">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Getting started</p>
                    <ul class="mt-2 space-y-1.5">
                        <li><a href="#base-url" class="font-medium text-slate-600 hover:text-indigo-600">Base URL & auth</a></li>
                        <li><a href="#errors" class="font-medium text-slate-600 hover:text-indigo-600">Error reference</a></li>
                        <li><a href="#idempotency" class="font-medium text-slate-600 hover:text-indigo-600">Idempotency</a></li>
                        <li><a href="#webhooks" class="font-medium text-slate-600 hover:text-indigo-600">Webhooks</a></li>
                        <li><a href="#rate-limits" class="font-medium text-slate-600 hover:text-indigo-600">Rate limits</a></li>
                    </ul>
                </div>
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Endpoints</p>
                    <ul class="mt-2 space-y-1.5">
                        <li><a href="#pan-verify" class="font-medium text-slate-600 hover:text-indigo-600">PAN Verification</a></li>
                        <li><a href="#gstin-verify" class="font-medium text-slate-600 hover:text-indigo-600">GSTIN Verification</a></li>
                        <li><a href="#gst-search" class="font-medium text-slate-600 hover:text-indigo-600">GST Search</a></li>
                        <li><a href="#company-verify" class="font-medium text-slate-600 hover:text-indigo-600">Company Verification</a></li>
                        <li><a href="#bank-verify" class="font-medium text-slate-600 hover:text-indigo-600">Bank Account Verify</a></li>
                    </ul>
                </div>
                <a href="#playground" class="block rounded-xl bg-indigo-600 px-4 py-2.5 text-center font-bold text-white shadow-sm hover:bg-indigo-500">
                    Try it live →
                </a>
            </div>
        </aside>

        <div class="min-w-0">
            <p class="text-xs font-bold uppercase tracking-widest text-indigo-600">Developer documentation</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">API reference</h1>
            <p class="mt-4 max-w-2xl text-lg leading-8 text-slate-600">
                One bearer key, JSON in, unified JSON out. Every endpoint below shows a real
                <strong>request</strong> and <strong>response</strong> you can copy-paste.
            </p>

            @php
                $endpoints = [
                    [
                        'id' => 'pan-verify',
                        'name' => 'PAN Verification',
                        'path' => '/v1/kyc/pan/verify',
                        'price' => '₹5.00 / call',
                        'desc' => 'Verify a PAN against Income Tax records — status, name match and date-of-birth match.',
                        'req_fields' => [
                            ['pan', 'string', 'yes', '10-character PAN (ABCDE1234F)'],
                            ['name_as_per_pan', 'string', 'yes', 'Full name exactly as printed on the PAN card'],
                            ['date_of_birth', 'string', 'yes', 'DOB in DD/MM/YYYY format'],
                            ['consent', 'boolean', 'yes', 'Must be true — resident consent is mandatory'],
                        ],
                        'req_json' => '{' . "\n" . '  "pan": "GUCPS1726M",' . "\n" . '  "name_as_per_pan": "ASHUTOSH SINGH",' . "\n" . '  "date_of_birth": "30/12/1995",' . "\n" . '  "consent": true' . "\n" . '}',
                        'res_json' => '{' . "\n" . '  "success": true,' . "\n" . '  "request_id": "as_req_9f3c81d2a4b0",' . "\n" . '  "data": {' . "\n" . '    "pan": "GUCPS1726M",' . "\n" . '    "status": "valid",' . "\n" . '    "status_code": "E",' . "\n" . '    "name_match": true,' . "\n" . '    "dob_match": true,' . "\n" . '    "aadhaar_seeding_status": "linked"' . "\n" . '  },' . "\n" . '  "billing": { "charged": true, "amount": 5.00, "currency": "INR" }' . "\n" . '}',
                        'err_json' => '{' . "\n" . '  "success": false,' . "\n" . '  "request_id": "as_req_2b77…",' . "\n" . '  "error": { "code": "PAN_NOT_FOUND", "message": "PAN not found in income tax records" }' . "\n" . '}',
                    ],
                    [
                        'id' => 'gstin-verify',
                        'name' => 'GSTIN Verification',
                        'path' => '/v1/kyc/gstin/verify',
                        'price' => '₹8.00 / call',
                        'desc' => 'Validate a GSTIN — format, registration status, legal name and state of registration.',
                        'req_fields' => [
                            ['gstin', 'string', 'yes', '15-character GSTIN (07AAAAA0000A1Z5)'],
                            ['consent', 'boolean', 'yes', 'Must be true'],
                        ],
                        'req_json' => '{' . "\n" . '  "gstin": "07AAAAA0000A1Z5",' . "\n" . '  "consent": true' . "\n" . '}',
                        'res_json' => '{' . "\n" . '  "success": true,' . "\n" . '  "request_id": "as_req_c41e…",' . "\n" . '  "data": {' . "\n" . '    "gstin": "07AAAAA0000A1Z5",' . "\n" . '    "status": "active",' . "\n" . '    "legal_name": "ACME INDUSTRIES PRIVATE LIMITED",' . "\n" . '    "state": "07",' . "\n" . '    "registration_date": "01-04-2019"' . "\n" . '  },' . "\n" . '  "billing": { "charged": true, "amount": 8.00, "currency": "INR" }' . "\n" . '}',
                        'err_json' => '{' . "\n" . '  "success": false,' . "\n" . '  "error": { "code": "GSTIN_CANCELLED", "message": "GSTIN is cancelled" }' . "\n" . '}',
                    ],
                    [
                        'id' => 'gst-search',
                        'name' => 'GST Search',
                        'path' => '/v1/business/gst/search',
                        'price' => '₹10.00 / call',
                        'desc' => 'Search GST registrations by legal name or PAN and get matching GSTINs with statuses.',
                        'req_fields' => [
                            ['legal_name', 'string', 'one of', 'Company/firm name to search'],
                            ['pan', 'string', 'one of', 'PAN to search registrations by'],
                            ['consent', 'boolean', 'yes', 'Must be true'],
                        ],
                        'req_json' => '{' . "\n" . '  "legal_name": "ACME INDUSTRIES",' . "\n" . '  "consent": true' . "\n" . '}',
                        'res_json' => '{' . "\n" . '  "success": true,' . "\n" . '  "request_id": "as_req_71aa…",' . "\n" . '  "data": {' . "\n" . '    "count": 2,' . "\n" . '    "results": [' . "\n" . '      { "gstin": "07AAAAA0000A1Z5", "legal_name": "ACME INDUSTRIES PVT LTD", "status": "active" },' . "\n" . '      { "gstin": "09AAAAA0000A1Z9", "legal_name": "ACME INDUSTRIES PRIVATE LIMITED", "status": "active" }' . "\n" . '    ]' . "\n" . '  }' . "\n" . '}',
                        'err_json' => '{' . "\n" . '  "success": false,' . "\n" . '  "error": { "code": "NO_MATCHES", "message": "No GST registrations matched" }' . "\n" . '}',
                    ],
                    [
                        'id' => 'company-verify',
                        'name' => 'Company Verification',
                        'path' => '/v1/business/company/verify',
                        'price' => '₹15.00 / call',
                        'desc' => 'Look up an Indian company by CIN — incorporation date, status, registered address and directors.',
                        'req_fields' => [
                            ['cin', 'string', 'yes', '21-character CIN (U74999UP2020PTC123456)'],
                            ['consent', 'boolean', 'yes', 'Must be true'],
                        ],
                        'req_json' => '{' . "\n" . '  "cin": "U74999UP2020PTC123456",' . "\n" . '  "consent": true' . "\n" . '}',
                        'res_json' => '{' . "\n" . '  "success": true,' . "\n" . '  "request_id": "as_req_5d0f…",' . "\n" . '  "data": {' . "\n" . '    "cin": "U74999UP2020PTC123456",' . "\n" . '    "name": "ACME INDUSTRIES PRIVATE LIMITED",' . "\n" . '    "status": "Active",' . "\n" . '    "incorporation_date": "14-08-2020",' . "\n" . '    "registered_address": "H-Block, Sector 63, Noida, UP201301",' . "\n" . '    "directors": [' . "\n" . '      { "name": "RAVI KUMAR", "din": "08123456" }' . "\n" . '    ]' . "\n" . '  }' . "\n" . '}',
                        'err_json' => '{' . "\n" . '  "success": false,' . "\n" . '  "error": { "code": "CIN_NOT_FOUND", "message": "No company found for this CIN" }' . "\n" . '}',
                    ],
                    [
                        'id' => 'bank-verify',
                        'name' => 'Bank Account Verification',
                        'path' => '/v1/business/bank/verify',
                        'price' => '₹12.00 / call',
                        'desc' => 'Penny-drop verification of an account number + IFSC — account exists, is active, and the name matches.',
                        'req_fields' => [
                            ['account_number', 'string', 'yes', 'Bank account number'],
                            ['ifsc', 'string', 'yes', '11-character IFSC (HDFC0000123)'],
                            ['name', 'string', 'no', 'Account holder name to match against'],
                            ['consent', 'boolean', 'yes', 'Must be true'],
                        ],
                        'req_json' => '{' . "\n" . '  "account_number": "50100212345678",' . "\n" . '  "ifsc": "HDFC0000123",' . "\n" . '  "name": "ASHUTOSH SINGH",' . "\n" . '  "consent": true' . "\n" . '}',
                        'res_json' => '{' . "\n" . '  "success": true,' . "\n" . '  "request_id": "as_req_88bc…",' . "\n" . '  "data": {' . "\n" . '    "account_exists": true,' . "\n" . '    "status": "active",' . "\n" . '    "name_at_bank": "ASHUTOSH SINGH",' . "\n" . '    "name_match": true,' . "\n" . '    "ifsc": { "bank": "HDFC BANK", "branch": "SECTOR 63 NOIDA" }' . "\n" . '  },' . "\n" . '  "billing": { "charged": true, "amount": 12.00, "currency": "INR" }' . "\n" . '}',
                        'err_json' => '{' . "\n" . '  "success": false,' . "\n" . '  "error": { "code": "ACCOUNT_NOT_FOUND", "message": "Account number does not exist at this IFSC" }' . "\n" . '}',
                    ],
                ];
            @endphp

            {{-- Base URL & auth --}}
            <section id="base-url" class="mt-12 scroll-mt-24 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-bold text-slate-900">Base URL & authentication</h2>
                <p class="mt-2 text-sm leading-6 text-slate-600">All requests use HTTPS with a bearer token from your API Keys page. Test keys (<code class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-xs">cyk_test_…</code>) hit the sandbox with separate rate limits; live keys (<code class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-xs">cyk_live_…</code>) bill your wallet.</p>
                <pre class="mt-4 overflow-x-auto rounded-xl bg-slate-900 px-5 py-4 text-[13px] leading-6 text-slate-300"><code>Base URL:  <span class="text-emerald-400">https://api.checkyourkyc.in</span>
Headers:   Authorization: Bearer cyk_test_...
           Content-Type: application/json
           Idempotency-Key: &lt;unique-string&gt;   (recommended)</code></pre>
            </section>

            {{-- Endpoint sections --}}
            @foreach ($endpoints as $ep)
                <section id="{{ $ep['id'] }}" class="mt-8 scroll-mt-24 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <span class="rounded-md bg-emerald-100 px-2 py-1 text-xs font-black tracking-wide text-emerald-700">POST</span>
                            <code class="font-mono text-sm font-bold text-slate-800">{{ $ep['path'] }}</code>
                        </div>
                        <span class="rounded-full bg-indigo-50 px-3 py-1 text-xs font-bold text-indigo-600">{{ $ep['price'] }}</span>
                    </div>
                    <h2 class="mt-4 text-xl font-bold text-slate-900">{{ $ep['name'] }}</h2>
                    <p class="mt-1.5 text-sm leading-6 text-slate-600">{{ $ep['desc'] }}</p>

                    {{-- Request parameters --}}
                    <h3 class="mt-6 text-xs font-bold uppercase tracking-wider text-slate-400">Request parameters</h3>
                    <div class="mt-2 overflow-x-auto rounded-xl border border-slate-200">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th class="px-4 py-2.5">Field</th>
                                    <th class="px-4 py-2.5">Type</th>
                                    <th class="px-4 py-2.5">Required</th>
                                    <th class="px-4 py-2.5">Description</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($ep['req_fields'] as $f)
                                    <tr>
                                        <td class="px-4 py-2.5 font-mono text-xs font-bold text-slate-800">{{ $f[0] }}</td>
                                        <td class="px-4 py-2.5 text-xs text-slate-500">{{ $f[1] }}</td>
                                        <td class="px-4 py-2.5 text-xs {{ $f[2] === 'yes' ? 'font-semibold text-rose-600' : 'text-slate-500' }}">{{ $f[2] }}</td>
                                        <td class="px-4 py-2.5 text-xs text-slate-600">{{ $f[3] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-6 grid gap-5 lg:grid-cols-2">
                        <div>
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400">Request · cURL</h3>
                            <pre class="mt-2 overflow-x-auto rounded-xl bg-slate-900 px-4 py-3.5 text-[12.5px] leading-6 text-slate-300"><code><span class="text-slate-500">curl -X POST</span> "https://api.checkyourkyc.in{{ $ep['path'] }}" \
  <span class="text-emerald-400">-H</span> "Authorization: Bearer cyk_test_..." \
  <span class="text-emerald-400">-H</span> "Idempotency-Key: ord_{{ substr($ep['id'], 0, 6) }}_1042" \
  <span class="text-emerald-400">-H</span> "Content-Type: application/json" \
  <span class="text-emerald-400">-d</span> '{{ preg_replace("/\n\s*/", " ", $ep['req_json']) }}'</code></pre>
                        </div>
                        <div>
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400">Request body</h3>
                            <pre class="mt-2 overflow-x-auto rounded-xl border border-slate-200 bg-slate-50 px-4 py-3.5 text-[12.5px] leading-6 text-slate-700"><code>{{ $ep['req_json'] }}</code></pre>
                        </div>
                    </div>

                    <div class="mt-6 grid gap-5 lg:grid-cols-2">
                        <div>
                            <h3 class="text-xs font-bold uppercase tracking-wider text-emerald-600">Response · 200 OK</h3>
                            <pre class="mt-2 overflow-x-auto rounded-xl border border-emerald-200 bg-emerald-50/60 px-4 py-3.5 text-[12.5px] leading-6 text-slate-700"><code>{{ $ep['res_json'] }}</code></pre>
                        </div>
                        <div>
                            <h3 class="text-xs font-bold uppercase tracking-wider text-rose-600">Response · business rejection</h3>
                            <pre class="mt-2 overflow-x-auto rounded-xl border border-rose-200 bg-rose-50/60 px-4 py-3.5 text-[12.5px] leading-6 text-slate-700"><code>{{ $ep['err_json'] }}</code></pre>
                        </div>
                    </div>
                </section>
            @endforeach

            {{-- Errors --}}
            <section id="errors" class="mt-8 scroll-mt-24 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-bold text-slate-900">Error reference</h2>
                <p class="mt-2 text-sm text-slate-600">Every error uses the same envelope: <code class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-xs">{ success:false, request_id, error:{ code, message } }</code></p>
                <div class="mt-4 overflow-x-auto rounded-xl border border-slate-200">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-4 py-2.5">HTTP</th>
                                <th class="px-4 py-2.5">Code</th>
                                <th class="px-4 py-2.5">Meaning</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm">
                            @foreach ([
                                ['200', 'OK / business rejection', 'Verification completed — check success and data. Rejections are still HTTP200 with success:false.'],
                                ['400', 'VALIDATION_ERROR', 'Missing or malformed fields (bad PAN shape, missing consent…).'],
                                ['401', 'INVALID_API_KEY', 'Missing, malformed, revoked or test/live mismatched key.'],
                                ['402', 'INSUFFICIENT_BALANCE', 'Wallet balance is below the API price. Top up to continue.'],
                                ['403', 'NOT_ALLOWED', 'API disabled for your account, category not permitted, or IP not in allowlist.'],
                                ['429', 'RATE_LIMITED', 'Per-key rate limit exceeded — respect the Retry-After header.'],
                                ['502', 'PROVIDER_ERROR', 'All upstream providers failed — technical failures are refunded.'],
                                ['504', 'PROVIDER_TIMEOUT', 'Upstream timed out — refunded automatically if non-billable.'],
                            ] as $row)
                                <tr>
                                    <td class="px-4 py-2.5 font-mono text-xs font-bold {{ str_starts_with($row[0], '2') ? 'text-emerald-600' : ($row[0][0] === '4' ? 'text-amber-600' : 'text-rose-600') }}">{{ $row[0] }}</td>
                                    <td class="px-4 py-2.5 font-mono text-xs font-bold text-slate-800">{{ $row[1] }}</td>
                                    <td class="px-4 py-2.5 text-xs text-slate-600">{{ $row[2] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- Idempotency --}}
            <section id="idempotency" class="mt-8 scroll-mt-24 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-bold text-slate-900">Idempotency</h2>
                <p class="mt-2 text-sm leading-6 text-slate-600">
                    Send a unique <code class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-xs">Idempotency-Key</code>
                    header with every POST. Retrying with the same key replays the original response and
                    <strong>never bills you twice</strong> — safe for timeouts and network retries. Keys are scoped to your
                    organisation and retained for24 hours.
                </p>
                <pre class="mt-4 overflow-x-auto rounded-xl bg-slate-900 px-5 py-4 text-[13px] leading-6 text-slate-300"><code><span class="text-slate-500"># first call</span>
Idempotency-Key: <span class="text-emerald-400">ord_1042_pan</span>  → 200, billed ₹5
<span class="text-slate-500"># retry after timeout — same key</span>
Idempotency-Key: <span class="text-emerald-400">ord_1042_pan</span>  → 200 replay, <span class="text-amber-300">no second charge</span></code></pre>
            </section>

            {{-- Webhooks --}}
            <section id="webhooks" class="mt-8 scroll-mt-24 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-bold text-slate-900">Webhooks</h2>
                <p class="mt-2 text-sm leading-6 text-slate-600">
                    Subscribe an HTTPS URL in your dashboard (transaction results, wallet low-balance,
                    onboarding status changes). Each delivery carries an HMAC-SHA256 signature header computed
                    from your endpoint secret — verify it before processing. Failures retry with backoff and the
                    full delivery log is visible under Webhooks.
                </p>
                <pre class="mt-4 overflow-x-auto rounded-xl bg-slate-900 px-5 py-4 text-[13px] leading-6 text-slate-300"><code><span class="text-slate-500">// verify the signature (Node example)</span>
<span class="text-sky-400">const</span> crypto = require(<span class="text-emerald-400">'crypto'</span>);
<span class="text-sky-400">const</span> expected = crypto
  .createHmac(<span class="text-emerald-400">'sha256'</span>, process.env.WEBHOOK_SECRET)
  .update(rawBody)
  .digest(<span class="text-emerald-400">'hex'</span>);
<span class="text-sky-400">if</span> (!crypto.timingSafeEqual(Buffer.from(signature), Buffer.from(expected))) {
  <span class="text-sky-400">throw new</span> Error(<span class="text-emerald-400">'Invalid signature'</span>);
}</code></pre>
            </section>

            {{-- Rate limits --}}
            <section id="rate-limits" class="mt-8 scroll-mt-24 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-bold text-slate-900">Rate limits</h2>
                <p class="mt-2 text-sm leading-6 text-slate-600">
                    Rate limits are per API key and reset every minute. Test keys default to
                    <strong>60 requests/min</strong>, live keys scale with your plan. Exceeding the limit returns
                    <code class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-xs">429</code> with a
                    <code class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-xs">Retry-After</code> header.
                    You can also IP-restrict any key to a whitelist of addresses.
                </p>
            </section>

            {{-- Playground CTA --}}
            <section id="playground" class="mt-8 scroll-mt-24 overflow-hidden rounded-2xl bg-gradient-to-r from-indigo-600 to-violet-600 p-6 text-white shadow-lg">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-bold">Test these endpoints without code</h2>
                        <p class="mt-1 text-sm text-indigo-100">The in-dashboard playground runs live test-key calls and shows the raw JSON response.</p>
                    </div>
                    <div class="flex gap-3">
                        <a href="{{ route('register') }}" class="rounded-xl bg-white px-5 py-2.5 text-sm font-bold text-indigo-700 hover:bg-indigo-50">Get a test key</a>
                        <a href="{{ route('login') }}" class="rounded-xl px-5 py-2.5 text-sm font-bold ring-1 ring-inset ring-white/40 hover:bg-white/10">Open playground</a>
                    </div>
                </div>
            </section>
        </div>
    </div>
</div>
@endsection

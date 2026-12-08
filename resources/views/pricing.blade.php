@extends('layouts.app')

@section('title', 'Pricing')

@section('content')
<div class="mx-auto max-w-6xl px-4 py-14 sm:px-6">
    <div class="mx-auto max-w-2xl text-center">
        <span class="inline-flex items-center gap-2 rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700 ring-1 ring-inset ring-indigo-200">
            Transparent, per-call pricing
        </span>
        <h1 class="mt-4 text-4xl font-bold tracking-tight text-slate-900">Pricing</h1>
        <p class="mt-4 text-lg leading-8 text-slate-600">
            Start with <strong>₹500 trial credit = 100 checks, valid 30 days</strong>. After that, pay per call —
            every API has its own price. No unlimited plans, no surprises.
        </p>
    </div>

    <div class="mt-12 grid gap-6 sm:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-widest text-slate-400">Trial</p>
            <p class="mt-3 text-3xl font-bold text-slate-900">₹500</p>
            <p class="mt-1 text-sm text-slate-500">one-time · 100 checks · 30 days</p>
            <ul class="mt-4 space-y-2 text-sm text-slate-600">
                <li>✓ Full API catalogue access</li>
                <li>✓ Test + live API keys</li>
                <li>✓ Wallet, analytics, webhooks</li>
                <li>✓ Email support</li>
            </ul>
            <a href="{{ route('register') }}" class="mt-6 block rounded-lg bg-indigo-600 px-4 py-2.5 text-center text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">
                Start free trial
            </a>
        </div>

        <div class="rounded-2xl border border-indigo-600 bg-white p-6 shadow-lg ring-1 ring-indigo-600">
            <p class="text-xs font-semibold uppercase tracking-widest text-indigo-600">Pay as you go</p>
            <p class="mt-3 text-3xl font-bold text-slate-900">Per call</p>
            <p class="mt-1 text-sm text-slate-500">recharge from ₹500 via UPI / card / NEFT</p>
            <ul class="mt-4 space-y-2 text-sm text-slate-600">
                <li>✓ Everything in Trial</li>
                <li>✓ Priority routing + failover</li>
                <li>✓ Team members &amp; roles</li>
                <li>✓ Signed webhooks</li>
            </ul>
            <a href="{{ route('register') }}" class="mt-6 block rounded-lg bg-indigo-600 px-4 py-2.5 text-center text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">
                Create account
            </a>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-widest text-slate-400">Enterprise</p>
            <p class="mt-3 text-3xl font-bold text-slate-900">Custom</p>
            <p class="mt-1 text-sm text-slate-500">volume pricing · SLA · invoicing</p>
            <ul class="mt-4 space-y-2 text-sm text-slate-600">
                <li>✓ Dedicated rate limits</li>
                <li>✓ Custom provider mix</li>
                <li>✓ GST invoices &amp; PO billing</li>
                <li>✓ Priority support</li>
            </ul>
            <a href="mailto:support@checkyourkyc.in" class="mt-6 block rounded-lg border border-slate-300 px-4 py-2.5 text-center text-sm font-semibold text-slate-700 hover:bg-slate-50">
                Contact sales
            </a>
        </div>
    </div>

    <div class="mt-14 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-6 py-4">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Per-API prices (excl. GST)</h2>
        </div>
        <table class="min-w-full divide-y divide-slate-100 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-6 py-3">API</th>
                    <th class="px-6 py-3">Category</th>
                    <th class="px-6 py-3 text-right">Price per call</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-50">
                @foreach ($services as $service)
                    <tr>
                        <td class="px-6 py-3">
                            <span class="font-medium text-slate-800">{{ $service->name }}</span>
                            <code class="ml-2 text-xs text-slate-400">{{ $service->endpoint }}</code>
                        </td>
                        <td class="px-6 py-3 text-slate-500">{{ $service->category?->name ?? '—' }}</td>
                        <td class="px-6 py-3 text-right font-semibold text-slate-800">₹{{ rtrim(rtrim(number_format((float) $service->base_price, 2, '.', ''), '0'), '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="mt-10 rounded-2xl bg-slate-900 p-8 text-center text-slate-100">
        <h2 class="text-xl font-bold">Ready to verify?</h2>
        <p class="mt-2 text-sm text-slate-300">One API key, every provider, automatic failover.</p>
        <a href="{{ route('register') }}" class="mt-5 inline-block rounded-lg bg-white px-6 py-3 text-sm font-semibold text-slate-900 hover:bg-slate-100">
            Start your free trial →
        </a>
    </div>
</div>
@endsection

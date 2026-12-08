@extends('layouts.dashboard')

@section('title', 'Support')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900">Support</h1>
        <p class="mt-1 text-sm text-slate-500">We usually reply within one business day (PRD §8.11).</p>
    </div>

    @if (session('status'))
        <div class="mb-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-700 ring-1 ring-inset ring-emerald-200">{{ session('status') }}</div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <form method="POST" action="{{ route('dashboard.support.submit') }}" class="lg:col-span-2 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            @csrf
            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Open a ticket</h2>

            <div class="mt-4">
                <label class="block text-sm font-medium text-slate-700">Subject</label>
                <input name="subject" value="{{ old('subject') }}" required
                       class="mt-1.5 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                @error('subject')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div class="mt-4">
                <label class="block text-sm font-medium text-slate-700">Message</label>
                <textarea name="message" rows="7" required placeholder="Describe the issue — include request_id from the response if it's about a specific call."
                          class="mt-1.5 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('message') }}</textarea>
                @error('message')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
            </div>

            <button class="mt-5 rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">
                Submit ticket
            </button>
        </form>

        <div class="space-y-4">
            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Direct contact</h2>
                <ul class="mt-3 space-y-2 text-sm text-slate-600">
                    <li>✉️ <a href="mailto:support@checkyourkyc.in" class="text-indigo-600 hover:underline">support@checkyourkyc.in</a></li>
                    <li>📍 BSI Business Park, H-Block, 160,<br>&nbsp;&nbsp;&nbsp;&nbsp;3rd Floor, 302, Sector-63,<br>&nbsp;&nbsp;&nbsp;&nbsp;Noida, UP 201301</li>
                </ul>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Quick answers</h2>
                <dl class="mt-3 space-y-3 text-sm text-slate-600">
                    <div>
                        <dt class="font-medium text-slate-800">Where is my request_id?</dt>
                        <dd>In every API response (<code>request_id</code>), in Transactions, and in Playground output.</dd>
                    </div>
                    <div>
                        <dt class="font-medium text-slate-800">Charged but shouldn't be?</dt>
                        <dd>Non-billable outcomes are auto-refunded instantly — check the ledger type <code>refund</code>.</dd>
                    </div>
                    <div>
                        <dt class="font-medium text-slate-800">429 responses?</dt>
                        <dd>Your plan's per-minute limit — see Account Settings, or contact us to raise it.</dd>
                    </div>
                </dl>
            </div>
        </div>
    </div>
@endsection

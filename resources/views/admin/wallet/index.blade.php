@extends('layouts.dashboard')

@section('title', 'Wallet Management')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Wallet Management</h1>
            <p class="mt-1 text-sm text-slate-500">Balances and manual adjustments — every movement audited (PRD §7.9).</p>
        </div>
        <div class="text-right">
            <p class="text-xs uppercase tracking-wide text-slate-400">Wallet liability</p>
            <p class="text-xl font-bold text-slate-900">₹{{ number_format($liability, 2) }}</p>
        </div>
    </div>

    @if (session('status'))
        <div class="mb-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-700 ring-1 ring-inset ring-emerald-200">{{ session('status') }}</div>
    @endif

    <form method="GET" action="{{ route('admin.wallet.index') }}" class="mb-4 flex gap-2">
        <input type="text" name="q" value="{{ $q }}" placeholder="Search business or email…"
               class="w-72 rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
        <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-slate-800">Search</button>
    </form>

    <div class="space-y-3">
        @forelse ($organisations as $org)
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h2 class="font-semibold text-slate-900">{{ $org->name }}</h2>
                        <p class="text-xs text-slate-400">{{ $org->email }} · low-balance alert below ₹{{ number_format((float) $org->low_balance_threshold, 0) }}</p>
                    </div>
                    <div class="text-right">
                        <p class="text-xs uppercase tracking-wide text-slate-400">Balance</p>
                        <p class="text-lg font-bold text-slate-900">₹{{ number_format((float) ($org->wallet?->balance ?? 0), 2) }}</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('admin.wallet.adjust', $org) }}"
                      class="mt-4 flex flex-wrap items-end gap-3 border-t border-slate-100 pt-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-medium text-slate-500">Direction</label>
                        <select name="direction" class="mt-1 rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="credit">Credit</option>
                            <option value="debit">Debit</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-500">Amount (₹)</label>
                        <input type="number" step="0.01" min="0.01" name="amount" required
                               class="mt-1 w-32 rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                    <div class="flex-1 min-w-52">
                        <label class="block text-xs font-medium text-slate-500">Note (required)</label>
                        <input name="note" required maxlength="200" placeholder="e.g. goodwill credit — SLA incident"
                               class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                    <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-slate-800">
                        Adjust
                    </button>
                    @error('amount')<p class="w-full text-sm text-rose-600">{{ $message }}</p>@enderror
                    @error('note')<p class="w-full text-sm text-rose-600">{{ $message }}</p>@enderror
                </form>
            </div>
        @empty
            <div class="rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-400">
                No businesses found.
            </div>
        @endforelse
    </div>

    <div class="mt-4">{{ $organisations->links() }}</div>
@endsection

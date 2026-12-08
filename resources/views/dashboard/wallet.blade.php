@extends('layouts.dashboard')

@section('title', 'Wallet')

@section('content')
<div class="mx-auto max-w-5xl space-y-6">
    <div>
        <h1 class="text-xl font-bold text-slate-900">Wallet</h1>
        <p class="text-sm text-slate-500">Prepaid balance used to bill API calls. Every API has its own per-call price.</p>
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Available balance</p>
            <p class="mt-2 text-3xl font-bold text-slate-900">₹{{ number_format((float) ($wallet->balance ?? 0), 2) }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Lifetime credited</p>
            <p class="mt-2 text-2xl font-bold text-emerald-600">₹{{ number_format((float) ($wallet->lifetime_credit ?? 0), 2) }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Lifetime spent</p>
            <p class="mt-2 text-2xl font-bold text-slate-700">₹{{ number_format((float) ($wallet->lifetime_debit ?? 0), 2) }}</p>
        </div>
    </div>

    <div class="rounded-2xl border border-indigo-100 bg-indigo-50 p-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="text-sm text-indigo-900">
                <strong>Add funds</strong> — UPI / card / NEFT. Your trial credit of
                <strong>₹500 (100 checks / 30 days)</strong> is already applied.
            </div>
        </div>
        <form method="POST" action="{{ route('dashboard.wallet.addFunds') }}" class="mt-3 flex flex-wrap items-center gap-2">
            @csrf
            <select name="amount" class="rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                @foreach ([500, 1000, 2500, 5000, 10000] as $amt)
                    <option value="{{ $amt }}">₹{{ number_format($amt) }}</option>
                @endforeach
                <option value="20000">₹20,000</option>
            </select>
            <select name="method" class="rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                <option value="upi">UPI</option>
                <option value="card">Card</option>
                <option value="neft">NEFT / Bank transfer</option>
            </select>
            <button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">
                Add funds
            </button>
            <span class="text-xs text-indigo-500">settles instantly in this environment</span>
            @error('amount')<p class="w-full text-sm text-rose-600">{{ $message }}</p>@enderror
        </form>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-700">Ledger</h2>
        </div>
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-medium uppercase tracking-wide text-slate-400">
                <tr>
                    <th class="px-5 py-3">Date</th>
                    <th class="px-5 py-3">Type</th>
                    <th class="px-5 py-3">Note</th>
                    <th class="px-5 py-3 text-right">Amount</th>
                    <th class="px-5 py-3 text-right">Balance</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($ledger ?? [] as $tx)
                    <tr>
                        <td class="px-5 py-3.5 text-slate-500">{{ $tx->created_at->format('d M Y, H:i') }}</td>
                        <td class="px-5 py-3.5">
                            <span class="rounded-full px-2 py-0.5 text-xs font-semibold
                                {{ in_array($tx->type->value, ['credit', 'manual_credit', 'refund']) ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                {{ str_replace('_', ' ', $tx->type->value) }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 text-slate-600">{{ $tx->note ?? '—' }}</td>
                        <td class="px-5 py-3.5 text-right font-medium {{ in_array($tx->type->value, ['credit', 'manual_credit', 'refund']) ? 'text-emerald-600' : 'text-slate-700' }}">
                            {{ in_array($tx->type->value, ['credit', 'manual_credit', 'refund']) ? '+' : '−' }}₹{{ number_format((float) $tx->amount, 2) }}
                        </td>
                        <td class="px-5 py-3.5 text-right text-slate-500">₹{{ number_format((float) $tx->balance_after, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-5 py-10 text-center text-slate-400">No wallet activity yet.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="px-5 py-3">
            {{ ($ledger ?? collect())->links() }}
        </div>
    </div>
</div>
@endsection

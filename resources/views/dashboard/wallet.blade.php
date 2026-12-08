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

    <div class="rounded-2xl border border-indigo-100 bg-indigo-50 px-5 py-4 text-sm text-indigo-900">
        <strong>Add funds</strong> — UPI / NEFT / card top-ups are coming soon in the next release.
        Your trial credit of <strong>₹500 (100 checks / 30 days)</strong> is already applied.
        Need more? Write to <a href="mailto:support@checkyourkyc.in" class="font-semibold underline">support@checkyourkyc.in</a>.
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

<?php

namespace App\Http\Controllers\Admin;

use App\Enums\WalletTransactionType;
use App\Models\Organisation;
use App\Services\Audit\AuditLogger;
use App\Services\Wallet\WalletService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * Wallet Management (PRD §7.9): balances + manual credit/debit.
 * Every movement goes through WalletService and is audited with performed_by.
 */
class WalletController extends Controller
{
    public function __construct(private readonly WalletService $wallets)
    {
    }

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $query = Organisation::with('wallet')->orderBy('name');
        if ($q !== '') {
            $query->where(fn ($sub) => $sub->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%"));
        }
        $organisations = $query->paginate(20)->withQueryString();

        $liability = (float) \App\Models\Wallet::sum('balance');

        return view('admin.wallet.index', compact('organisations', 'liability', 'q'));
    }

    public function adjust(Request $request, Organisation $organisation)
    {
        $data = $request->validate([
            'direction' => ['required', 'in:credit,debit'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:1000000'],
            'note' => ['required', 'string', 'max:200'],
        ]);

        $amount = round((float) $data['amount'], 2);
        $admin = $request->user();

        try {
            if ($data['direction'] === 'credit') {
                $this->wallets->credit($organisation, $amount, WalletTransactionType::ManualCredit, [
                    'performed_by' => $admin->id,
                    'note' => $data['note'],
                    'reference_type' => 'admin_adjustment',
                    'reference_id' => $admin->id,
                ]);
            } else {
                $this->wallets->debit($organisation, $amount, [
                    'performed_by' => $admin->id,
                    'note' => $data['note'],
                    'reference_type' => 'admin_adjustment',
                    'reference_id' => $admin->id,
                ]);
            }
        } catch (\App\Services\Wallet\InsufficientBalanceException) {
            return back()->withErrors(['amount' => 'Debit exceeds available balance.']);
        }

        AuditLogger::log('wallet.'.$data['direction'], 'organisation', $organisation->id, [
            'balance' => (float) $organisation->wallet?->fresh()->balance,
        ], [
            'direction' => $data['direction'],
            'amount' => $amount,
            'note' => $data['note'],
            'performed_by' => $admin->email,
        ]);

        return back()->with('status', sprintf(
            '%s ₹%s to %s — new balance ₹%s.',
            $data['direction'] === 'credit' ? 'Credited' : 'Debited',
            number_format($amount, 2),
            $organisation->name,
            number_format((float) $organisation->wallet?->fresh()->balance, 2),
        ));
    }
}

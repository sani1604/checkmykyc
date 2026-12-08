<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\WalletTransactionType;
use App\Notifications\WalletCreditedNotification;
use App\Services\Audit\AuditLogger;
use App\Services\Wallet\WalletService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;

class WalletController extends Controller
{
    public function __construct(private readonly WalletService $wallets)
    {
    }

    public function index(Request $request)
    {
        $organisation = Auth::user()->organisation;
        $wallet = $organisation->wallet;

        $ledger = $wallet
            ? $wallet->transactions()->latest()->paginate(15)
            : null;

        return view('dashboard.wallet', compact('organisation', 'wallet', 'ledger'));
    }

    /**
     * Add funds (PRD §8.8) — sandbox top-up flow: UPI/card/NEFT are settled
     * instantly in this environment; every credit goes through WalletService.
     */
    public function addFunds(Request $request)
    {
        $organisation = Auth::user()->organisation;
        $user = Auth::user();

        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:100', 'max:50000'],
            'method' => ['required', 'in:upi,card,neft'],
        ]);

        $amount = (float) $data['amount'];

        $tx = $this->wallets->credit($organisation, $amount, WalletTransactionType::Credit, [
            'reference_type' => 'topup',
            'reference_id' => $user->id,
            'request_id' => 'topup_'.$user->id.'_'.now()->timestamp,
            'performed_by' => $user->id,
            'note' => 'Add funds — '.strtoupper($data['method']).' top-up',
        ]);

        AuditLogger::log('wallet.topup', 'wallet', $organisation->wallet?->id, null, [
            'amount' => $amount, 'method' => $data['method'], 'by' => $user->email,
        ]);

        try {
            $user->notify(new WalletCreditedNotification($amount, $organisation->wallet?->fresh()->balance ?? $amount));
        } catch (\Throwable) {
            // notification failure must not fail the top-up
        }

        return back()->with('status', sprintf('₹%s added via %s. New balance: ₹%s.',
            number_format($amount, 2),
            strtoupper($data['method']),
            number_format((float) ($organisation->wallet?->fresh()->balance ?? 0), 2),
        ));
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Models\Organisation;
use App\Models\Transaction;
use App\Services\Audit\AuditLogger;
use App\Services\Wallet\WalletService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * Admin Transactions (PRD §7.10): filters + refund action.
 * Refunds credit the customer wallet via WalletService and are audited.
 */
class TransactionController extends Controller
{
    public function __construct(private readonly WalletService $wallets)
    {
    }

    public function index(Request $request)
    {
        $query = Transaction::with(['organisation', 'service', 'provider'])->latest();

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        if ($orgId = $request->query('organisation_id')) {
            $query->where('organisation_id', $orgId);
        }
        if ($serviceId = $request->query('service_id')) {
            $query->where('api_service_id', $serviceId);
        }
        if ($q = trim((string) $request->query('q'))) {
            $query->where('public_request_id', 'like', "%{$q}%");
        }

        $transactions = $query->paginate(25)->withQueryString();
        $organisations = Organisation::orderBy('name')->get(['id', 'name']);
        $services = \App\Models\ApiService::orderBy('name')->get(['id', 'name']);

        return view('admin.transactions.index', compact('transactions', 'organisations', 'services'));
    }

    public function refund(Request $request, Transaction $transaction)
    {
        if (! $transaction->billable || $transaction->refund_status === 'auto_refunded') {
            return back()->withErrors(['refund' => 'This transaction was not billed to the customer (or is already refunded).']);
        }
        if ($transaction->refund_status !== null) {
            return back()->withErrors(['refund' => 'A refund already exists for this transaction.']);
        }

        $request->validate(['reason' => ['required', 'string', 'max:300']]);

        $amount = (float) $transaction->customer_price;
        $organisation = Organisation::findOrFail($transaction->organisation_id);

        $this->wallets->credit($organisation, $amount, \App\Enums\WalletTransactionType::Refund, [
            'idempotency_key' => 'admin-refund:'.$transaction->public_request_id,
            'reference_type' => 'transaction',
            'reference_id' => $transaction->id,
            'request_id' => $transaction->public_request_id,
            'performed_by' => $request->user()->id,
            'note' => 'Admin refund: '.$request->reason,
        ]);

        $transaction->update(['refund_status' => 'processed', 'status' => \App\Enums\TransactionStatus::Refunded]);

        AuditLogger::log('transaction.refunded', 'transaction', $transaction->id, [
            'refund_status' => null, 'status' => 'success',
        ], [
            'refund_status' => 'processed',
            'amount' => $amount,
            'reason' => $request->reason,
            'by' => $request->user()->email,
        ]);

        return back()->with('status', sprintf('Refunded ₹%s for %s.', number_format($amount, 2), $transaction->public_request_id));
    }
}

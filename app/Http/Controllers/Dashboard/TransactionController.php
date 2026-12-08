<?php

namespace App\Http\Controllers\Dashboard;

use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TransactionController extends Controller
{
    public function index(Request $request)
    {
        $organisation = Auth::user()->organisation;

        $query = Transaction::where('organisation_id', $organisation->id)
            ->with(['service', 'provider']);

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        if ($q = trim((string) $request->query('q'))) {
            $query->where(function ($sub) use ($q) {
                $sub->where('public_request_id', 'like', "%{$q}%")
                    ->orWhere('idempotency_key', 'like', "%{$q}%");
            });
        }

        $transactions = $query->latest()->paginate(20)->withQueryString();

        return view('dashboard.transactions', compact('organisation', 'transactions'));
    }

    /** PRD §8.7 — invoice-style CSV export. */
    public function export(): StreamedResponse
    {
        $organisation = Auth::user()->organisation;

        $filename = 'checkyourkyc-transactions-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($organisation) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Request ID', 'Date', 'API', 'Provider', 'Status', 'Billable', 'Amount (INR)', 'Latency (ms)', 'Idempotency Key']);

            Transaction::where('organisation_id', $organisation->id)
                ->with(['service', 'provider'])
                ->orderByDesc('created_at')
                ->chunk(500, function ($rows) use ($handle) {
                    foreach ($rows as $t) {
                        fputcsv($handle, [
                            $t->public_request_id,
                            $t->created_at?->toDateTimeString(),
                            $t->service?->name ?? '-',
                            $t->provider?->name ?? '-',
                            $t->status->value,
                            $t->billable ? 'yes' : 'no',
                            number_format((float) $t->customer_price, 2, '.', ''),
                            $t->latency_ms ?? '',
                            $t->idempotency_key ?? '',
                        ]);
                    }
                });
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}

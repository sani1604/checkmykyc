<?php

namespace App\Http\Controllers\Admin;

use App\Models\Transaction;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

class AnalyticsController extends Controller
{
    public function index()
    {
        $since = now()->subDays(29)->startOfDay();
        $base = Transaction::where('transactions.created_at', '>=', $since);

        $totals = [
            'requests' => (clone $base)->count(),
            'success' => (clone $base)->where('status', 'success')->count(),
            'revenue' => (float) (clone $base)->where('billable', true)->sum('customer_price'),
            'cost' => (float) (clone $base)->sum('provider_cost'),
            'failovers' => (int) (clone $base)->sum('failover_count'),
        ];
        $totals['margin'] = $totals['revenue'] - $totals['cost'];

        $byDay = (clone $base)
            ->select(DB::raw('date(created_at) as day'),
                DB::raw('count(*) as requests'),
                DB::raw('sum(case when status = \'success\' then 1 else 0 end) as successes'),
                DB::raw('sum(case when billable = 1 then customer_price else 0 end) as revenue'))
            ->groupBy('day')->orderBy('day')->get();
        $maxDay = max(1, (int) ($byDay->max('requests') ?? 1));

        $byApi = (clone $base)
            ->join('api_services', 'api_services.id', '=', 'transactions.api_service_id')
            ->select('api_services.name as name', DB::raw('count(*) as requests'),
                DB::raw('sum(case when transactions.status = \'success\' then 1 else 0 end) as successes'),
                DB::raw('sum(case when transactions.billable = 1 then transactions.customer_price else 0 end) as revenue'),
                DB::raw('sum(transactions.provider_cost) as cost'))
            ->groupBy('api_services.name')->orderByDesc('requests')->get();

        $byProvider = (clone $base)
            ->join('providers', 'providers.id', '=', 'transactions.provider_id')
            ->select('providers.name as name', DB::raw('count(*) as requests'),
                DB::raw('sum(transactions.failover_count) as failovers'),
                DB::raw('avg(transactions.latency_ms) as avg_latency'))
            ->groupBy('providers.name')->orderByDesc('requests')->get();

        $byStatus = (clone $base)->select('status', DB::raw('count(*) as c'))
            ->groupBy('status')->orderByDesc('c')->get();

        $walletLiability = (float) \App\Models\Wallet::sum('balance');

        return view('admin.analytics.index', compact('totals', 'byDay', 'byApi', 'byProvider', 'byStatus', 'maxDay', 'walletLiability'));
    }
}

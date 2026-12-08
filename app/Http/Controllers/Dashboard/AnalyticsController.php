<?php

namespace App\Http\Controllers\Dashboard;

use App\Models\ApiService;
use App\Models\Transaction;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AnalyticsController extends Controller
{
    public function index()
    {
        $organisation = Auth::user()->organisation;
        $since = now()->subDays(29)->startOfDay();

        $base = Transaction::where('organisation_id', $organisation->id)
            ->where('transactions.created_at', '>=', $since);

        $total = (clone $base)->count();
        $success = (clone $base)->where('status', 'success')->count();
        $billed = (clone $base)->where('billable', true)->sum('customer_price');
        $avgLatency = (clone $base)->avg('latency_ms');

        $byDay = (clone $base)
            ->select(DB::raw("date(created_at) as day"),
                DB::raw('count(*) as requests'),
                DB::raw("sum(case when status = 'success' then 1 else 0 end) as successes"))
            ->groupBy('day')
            ->orderBy('day')
            ->get();

        $byApi = (clone $base)
            ->join('api_services', 'api_services.id', '=', 'transactions.api_service_id')
            ->select('api_services.name as name', 'api_services.slug as slug',
                DB::raw('count(*) as requests'),
                DB::raw("sum(case when transactions.status = 'success' then 1 else 0 end) as successes"),
                DB::raw('avg(transactions.latency_ms) as avg_latency'))
            ->groupBy('api_services.name', 'api_services.slug')
            ->orderByDesc('requests')
            ->get();

        $byStatus = (clone $base)
            ->select('status', DB::raw('count(*) as c'))
            ->groupBy('status')
            ->orderByDesc('c')
            ->get();

        $maxDay = max(1, (int) ($byDay->max('requests') ?? 1));

        return view('dashboard.analytics', compact(
            'organisation', 'total', 'success', 'billed', 'avgLatency',
            'byDay', 'byApi', 'byStatus', 'maxDay'
        ));
    }
}

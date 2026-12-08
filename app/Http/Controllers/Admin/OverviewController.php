<?php

namespace App\Http\Controllers\Admin;

use App\Models\ApiService;
use App\Models\Organisation;
use App\Models\Provider;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

class OverviewController extends Controller
{
    public function index()
    {
        $todayStart = now()->startOfDay();

        $stats = [
            'customers' => Organisation::count(),
            'active_customers' => Organisation::where('status', 'active')->count(),
            'providers' => Provider::count(),
            'active_providers' => Provider::where('status', 'active')->count(),
            'apis' => ApiService::where('status', 'enabled')->count(),
            'users' => User::count(),
            'requests_today' => Transaction::where('created_at', '>=', $todayStart)->count(),
            'revenue_today' => (float) Transaction::where('created_at', '>=', $todayStart)->sum('customer_price'),
            'provider_cost_today' => (float) Transaction::where('created_at', '>=', $todayStart)->sum('provider_cost'),
            'wallet_liability' => (float) DB::table('wallets')->sum('balance'),
            'providers_by_health' => Provider::select('health_status', DB::raw('count(*) as c'))
                ->groupBy('health_status')->pluck('c', 'health_status'),
        ];
        $stats['gross_profit_today'] = $stats['revenue_today'] - $stats['provider_cost_today'];

        $recentAudit = \App\Models\AuditLog::latest('created_at')->take(8)->get();

        return view('admin.overview', compact('stats', 'recentAudit'));
    }
}

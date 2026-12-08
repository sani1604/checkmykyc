<?php

namespace App\Http\Controllers\Dashboard;

use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;

class OverviewController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $organisation = $user->organisation;
        $wallet = $organisation?->wallet;

        $todayStart = now()->startOfDay();

        $stats = [
            'balance' => (float) ($wallet->balance ?? 0),
            'requests_today' => Transaction::where('organisation_id', $organisation?->id)
                ->where('created_at', '>=', $todayStart)->count(),
            'success_today' => Transaction::where('organisation_id', $organisation?->id)
                ->where('created_at', '>=', $todayStart)
                ->where('status', 'success')->count(),
            'spend_today' => (float) Transaction::where('organisation_id', $organisation?->id)
                ->where('created_at', '>=', $todayStart)
                ->sum('customer_price'),
            'api_keys' => $organisation?->apiKeys()->whereNull('revoked_at')->count() ?? 0,
        ];

        $onboarding = [
            'email_verified' => $user->hasVerifiedEmail(),
            'wallet_funded' => (float) ($wallet->balance ?? 0) > 0,
            'key_created' => $stats['api_keys'] > 0,
            'first_call' => Transaction::where('organisation_id', $organisation?->id)->exists(),
        ];
        $onboarding_complete = ! in_array(false, $onboarding, true);

        return view('dashboard.overview', compact('user', 'organisation', 'wallet', 'stats', 'onboarding', 'onboarding_complete'));
    }
}

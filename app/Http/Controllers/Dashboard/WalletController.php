<?php

namespace App\Http\Controllers\Dashboard;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;

class WalletController extends Controller
{
    public function index(Request $request)
    {
        $organisation = Auth::user()->organisation;
        $wallet = $organisation->wallet;

        $ledger = $wallet
            ? $wallet->transactions()->latest()->paginate(15)
            : null;

        return view('dashboard.wallet', compact('organisation', 'wallet', 'ledger'));
    }
}

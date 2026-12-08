<?php

namespace App\Http\Controllers\Dashboard;

use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;

class TransactionController extends Controller
{
    public function index(Request $request)
    {
        $organisation = Auth::user()->organisation;

        $transactions = Transaction::where('organisation_id', $organisation->id)
            ->with(['service', 'provider'])
            ->latest()
            ->paginate(20);

        return view('dashboard.transactions', compact('organisation', 'transactions'));
    }
}

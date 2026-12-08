<?php

namespace App\Http\Controllers\Dashboard;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;

class SupportController extends Controller
{
    public function index()
    {
        return view('dashboard.support', [
            'organisation' => Auth::user()->organisation,
        ]);
    }

    public function submit(Request $request)
    {
        $data = $request->validate([
            'subject' => ['required', 'string', 'max:160'],
            'message' => ['required', 'string', 'max:4000'],
        ]);

        $user = Auth::user();
        $body = "From: {$user->name} <{$user->email}> ({$user->organisation?->name})\n\n{$data['message']}";

        $admins = User::role('super_admin')->get();
        foreach ($admins as $admin) {
            $admin->notify(new \App\Notifications\SupportTicketNotification($data['subject'], $body, $user->id));
        }

        return back()->with('status', 'Ticket received — our team replies to support@checkyourkyc.in, usually within one business day.');
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Models\AuditLog;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;

/**
 * Notifications (PRD §7.14): recent platform events (support tickets,
 * system notices) plus the latest audit activity.
 */
class NotificationController extends Controller
{
    public function index()
    {
        $notifications = Auth::user()->notifications()->latest()->take(50)->get();
        $tickets = $notifications->filter(fn ($n) => ($n->type ?? '') === \App\Notifications\SupportTicketNotification::class);
        $other = $notifications->reject(fn ($n) => ($n->type ?? '') === \App\Notifications\SupportTicketNotification::class);

        $audit = AuditLog::latest()->take(30)->get();

        return view('admin.notifications.index', compact('tickets', 'other', 'audit'));
    }
}

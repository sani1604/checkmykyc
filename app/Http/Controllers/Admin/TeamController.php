<?php

namespace App\Http\Controllers\Admin;

use App\Models\User;
use App\Notifications\TeamInviteNotification;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Team & Permissions (PRD §7.15): invite operations/finance users,
 * assign platform roles.
 */
class TeamController extends Controller
{
    private const PLATFORM_ROLES = ['super_admin', 'operations_manager', 'finance_manager', 'customer'];

    public function index()
    {
        $members = User::with('organisation')
            ->whereHas('roles', fn ($q) => $q->whereIn('name', ['super_admin', 'operations_manager', 'finance_manager']))
            ->orderBy('name')
            ->get();

        $customers = User::role('customer')->with('organisation')->latest()->take(25)->get();

        return view('admin.team.index', compact('members', 'customers'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')],
            'role' => ['required', Rule::in(['operations_manager', 'finance_manager'])],
        ], [
            'role.in' => 'Invite as operations_manager or finance_manager (super_admin is seeded separately).',
        ]);

        $password = Str::password(16);
        $user = User::create([
            'organisation_id' => null,
            'name' => $request->name,
            'email' => $request->email,
            'role' => $request->role,
            'status' => 'active',
            'password' => Hash::make($password),
            'email_verified_at' => now(),
        ]);
        $user->syncRoles([$request->role]);

        $user->notify(new TeamInviteNotification('CheckYourKYC admin console', $password, $request->role));

        AuditLogger::log('admin.team_invited', 'user', $user->id, null, [
            'email' => $user->email, 'role' => $request->role,
        ]);

        return back()->with('status', "Invited {$user->email} as {$request->role}.");
    }

    public function updateRole(Request $request, User $user)
    {
        $data = $request->validate([
            'role' => ['required', Rule::in(self::PLATFORM_ROLES)],
        ]);

        $old = ['role' => $user->role, 'roles' => $user->getRoleNames()->all()];
        $user->update(['role' => $data['role']]);
        $user->syncRoles([$data['role']]);

        AuditLogger::log('admin.team_role_changed', 'user', $user->id, $old, $data);

        return back()->with('status', "{$user->name} is now {$data['role']}.");
    }
}

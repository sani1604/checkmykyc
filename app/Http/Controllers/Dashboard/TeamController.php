<?php

namespace App\Http\Controllers\Dashboard;

use App\Models\User;
use App\Notifications\TeamInviteNotification;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Team members (PRD §8.10): customer sub-roles owner/admin/developer/viewer.
 */
class TeamController extends Controller
{
    private const ROLES = ['owner', 'admin', 'developer', 'viewer'];

    public function index()
    {
        $organisation = Auth::user()->organisation;
        $members = $organisation->users()->orderBy('created_at')->get();

        return view('dashboard.team', [
            'organisation' => $organisation,
            'members' => $members,
            'roles' => self::ROLES,
        ]);
    }

    public function store(Request $request)
    {
        $organisation = Auth::user()->organisation;
        $inviter = Auth::user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')],
            'role' => ['required', Rule::in(self::ROLES)],
        ], [
            'role.in' => 'Choose one of: '.implode(', ', self::ROLES),
        ]);

        $isOwnerAction = $inviter->role === 'owner' || $inviter->hasRole('super_admin');
        if (in_array($data['role'], ['owner', 'admin'], true) && ! $isOwnerAction) {
            abort(403, 'Only an owner can invite owners or admins.');
        }

        $password = Str::password(16);
        $member = DB::transaction(function () use ($data, $organisation, $password) {
            $user = User::create([
                'organisation_id' => $organisation->id,
                'name' => $data['name'],
                'email' => $data['email'],
                'mobile' => null,
                'role' => $data['role'],
                'status' => 'active',
                'password' => Hash::make($password),
                'email_verified_at' => now(),
            ]);
            $user->syncRoles(['customer']);

            return $user;
        });

        $member->notify(new TeamInviteNotification($organisation->name, $password, $member->role));

        AuditLogger::log('team.invited', 'user', $member->id, null, [
            'email' => $member->email, 'role' => $member->role,
        ]);

        return back()->with('status', "Invitation sent to {$member->email} (role: {$member->role}). They can sign in with the password from the email.");
    }

    public function update(Request $request, User $user)
    {
        $organisation = Auth::user()->organisation;
        abort_unless($user->organisation_id === $organisation->id, 404);

        $inviter = Auth::user();
        if (in_array($user->role, ['owner', 'admin'], true) && $inviter->role !== 'owner' && ! $inviter->hasRole('super_admin')) {
            abort(403, 'Only an owner can change owner/admin roles.');
        }
        if ($user->id === $inviter->id) {
            return back()->withErrors(['role' => 'You cannot change your own role.']);
        }

        $data = $request->validate(['role' => ['required', Rule::in(self::ROLES)]]);
        $old = ['role' => $user->role];
        $user->update(['role' => $data['role']]);

        AuditLogger::log('team.role_changed', 'user', $user->id, $old, $data);

        return back()->with('status', "{$user->name} is now {$data['role']}.");
    }

    public function destroy(User $user)
    {
        $organisation = Auth::user()->organisation;
        abort_unless($user->organisation_id === $organisation->id, 404);

        $inviter = Auth::user();
        if ($user->id === $inviter->id) {
            return back()->withErrors(['team' => 'You cannot remove yourself.']);
        }
        if ($user->role === 'owner' && $inviter->role !== 'owner' && ! $inviter->hasRole('super_admin')) {
            abort(403, 'Only an owner can remove an owner.');
        }

        AuditLogger::log('team.removed', 'user', $user->id, ['email' => $user->email, 'role' => $user->role], null);
        $user->delete();

        return back()->with('status', "{$user->name} removed from the team.");
    }
}

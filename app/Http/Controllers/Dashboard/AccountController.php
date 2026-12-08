<?php

namespace App\Http\Controllers\Dashboard;

use App\Services\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AccountController extends Controller
{
    public function edit()
    {
        $user = Auth::user();
        $organisation = $user->organisation;

        return view('dashboard.account', compact('user', 'organisation'));
    }

    public function update(Request $request)
    {
        $user = Auth::user();
        $organisation = $user->organisation;

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'mobile' => ['nullable', 'string', 'max:20'],
            'organisation_name' => ['required', 'string', 'max:160'],
            'gstin' => ['nullable', 'string', 'max:20'],
            'business_type' => ['nullable', 'string', 'max:60'],
            'website' => ['nullable', 'url', 'max:200'],
            'address' => ['nullable', 'string', 'max:400'],
            'current_password' => ['nullable', 'string'],
            'new_password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ], [
            'new_password.confirmed' => 'The new password confirmation does not match.',
        ]);

        if ($data['new_password'] ?? null) {
            if (! Hash::check($data['current_password'] ?? '', $user->password)) {
                return back()->withErrors(['current_password' => 'Your current password is incorrect.'])->withInput();
            }
        }

        $userOld = ['name' => $user->name, 'mobile' => $user->mobile];
        $user->update([
            'name' => $data['name'],
            'mobile' => $data['mobile'] ?? $user->mobile,
        ]);
        if (! empty($data['new_password'])) {
            $user->update(['password' => Hash::make($data['new_password'])]);
        }

        $orgOld = [
            'name' => $organisation->name,
            'gstin' => $organisation->gstin,
            'business_type' => $organisation->business_type,
            'website' => $organisation->website,
            'address' => $organisation->address,
        ];
        $organisation->update([
            'name' => $data['organisation_name'],
            'gstin' => $data['gstin'] ?? $organisation->gstin,
            'business_type' => $data['business_type'] ?? $organisation->business_type,
            'website' => $data['website'] ?? $organisation->website,
            'address' => $data['address'] ?? $organisation->address,
        ]);

        AuditLogger::log('account.updated', 'user', $user->id, $userOld, ['name' => $user->name, 'mobile' => $user->mobile]);
        AuditLogger::log('organisation.updated', 'organisation', $organisation->id, $orgOld, [
            'name' => $organisation->name,
            'gstin' => $organisation->gstin,
            'business_type' => $organisation->business_type,
            'website' => $organisation->website,
            'address' => $organisation->address,
        ]);

        return back()->with('status', 'Account settings saved.');
    }
}

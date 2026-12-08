<?php

namespace App\Http\Controllers\Admin;

use App\Models\ApiKey;
use App\Services\Audit\AuditLogger;
use Illuminate\Routing\Controller;

class ApiKeyController extends Controller
{
    public function index()
    {
        $keys = ApiKey::with('organisation')
            ->latest()
            ->paginate(25);

        return view('admin.api-keys.index', compact('keys'));
    }

    public function revoke(ApiKey $apiKey)
    {
        if ($apiKey->isRevoked()) {
            return back()->with('status', 'Key was already revoked.');
        }

        $apiKey->update(['revoked_at' => now()]);
        AuditLogger::log('api_key.revoked', 'api_key', $apiKey->id, ['revoked_at' => null], [
            'revoked_at' => now()->toIso8601String(),
            'organisation_id' => $apiKey->organisation_id,
        ]);

        return back()->with('status', "Key {$apiKey->key_prefix}… revoked — effective immediately.");
    }
}

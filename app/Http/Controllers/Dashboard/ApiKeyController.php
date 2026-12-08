<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\ApiKeyType;
use App\Models\ApiKey;
use App\Notifications\ApiKeyCreatedNotification;
use App\Services\ApiKey\ApiKeyService;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ApiKeyController extends Controller
{
    public function __construct(private ApiKeyService $keys)
    {
    }

    public function index(Request $request)
    {
        $organisation = Auth::user()->organisation;

        $apiKeys = $organisation->apiKeys()->latest()->get();
        $flash = $request->session()->pull('new_api_key');

        return view('dashboard.api-keys', compact('organisation', 'apiKeys', 'flash'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'type' => ['required', Rule::in(['test', 'live'])],
        ]);

        $organisation = Auth::user()->organisation;

        if ($organisation === null) {
            return back()->withErrors(['organisation' => 'No organisation attached to this account.']);
        }

        if ($organisation->status !== 'active') {
            return back()->withErrors(['organisation' => 'Your organisation is suspended.']);
        }

        $issued = $this->keys->issue(
            $organisation,
            ApiKeyType::from($data['type']),
            $data['name'],
        );

        AuditLogger::log('api_key.created', 'api_keys', $issued['key']->id, null, [
            'name' => $issued['key']->name,
            'type' => $issued['key']->type->value,
            'key_prefix' => $issued['key']->key_prefix,
        ]);

        Auth::user()->notify(new ApiKeyCreatedNotification($issued['key']));

        $request->session()->flash('new_api_key', [
            'raw' => $issued['raw'],
            'id' => $issued['key']->id,
            'name' => $issued['key']->name,
            'type' => $issued['key']->type->value,
        ]);

        return redirect()->route('dashboard.api-keys.index')
            ->with('status', 'API key created — copy it now, it will not be shown again.');
    }

    public function destroy(Request $request, ApiKey $apiKey)
    {
        $organisation = Auth::user()->organisation;

        abort_unless($apiKey->organisation_id === $organisation?->id, 404);

        if (! $apiKey->isRevoked()) {
            AuditLogger::log('api_key.revoked', 'api_keys', $apiKey->id, [
                'revoked_at' => null,
            ], [
                'revoked_at' => now()->toDateTimeString(),
            ]);

            $this->keys->revoke($apiKey);
        }

        return redirect()->route('dashboard.api-keys.index')
            ->with('status', 'API key revoked. Requests using it will be rejected immediately.');
    }
}

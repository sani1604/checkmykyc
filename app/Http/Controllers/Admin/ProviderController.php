<?php

namespace App\Http\Controllers\Admin;

use App\Models\Provider;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Http;

class ProviderController extends Controller
{
    public function index()
    {
        $providers = Provider::withCount(['endpoints', 'mappings'])
            ->orderBy('priority')
            ->get();

        return view('admin.providers.index', compact('providers'));
    }

    public function update(Request $request, Provider $provider)
    {
        $data = $request->validate([
            'status' => ['required', 'in:active,inactive'],
            'priority' => ['required', 'integer', 'min:0', 'max:999'],
            'timeout_ms' => ['required', 'integer', 'min:500', 'max:60000'],
            'health_status' => ['required', 'in:healthy,degraded,down,unknown'],
        ]);

        $old = $provider->only(array_keys($data));
        $provider->update($data);

        AuditLogger::log('provider.updated', 'provider', $provider->id, $old, $data);

        return back()->with('status', "Provider {$provider->name} updated.");
    }

    /** Credential vault — super_admin only (route middleware), every view audited. */
    public function credentials(Provider $provider)
    {
        AuditLogger::log('provider.credentials_viewed', 'provider', $provider->id, null, ['code' => $provider->code]);

        $credentials = $provider->credentials;
        if (is_string($credentials)) {
            $credentials = json_decode($credentials, true) ?: [];
        }

        return view('admin.providers.credentials', compact('provider', 'credentials'));
    }

    /** Test connectivity — hits the provider base URL and reports latency. */
    public function test(Provider $provider)
    {
        $started = microtime(true);
        try {
            $response = Http::timeout(5)->get(rtrim($provider->base_url, '/').'/');
            $ms = (int) ((microtime(true) - $started) * 1000);
            $status = $response->successful() || in_array($response->status(), [401, 403, 404], true)
                ? 'healthy' : 'degraded';
            $message = "HTTP {$response->status()} in {$ms} ms";
        } catch (\Throwable $e) {
            $ms = (int) ((microtime(true) - $started) * 1000);
            $status = 'down';
            $message = 'Connection failed after '.$ms.' ms: '.\Illuminate\Support\Str::limit($e->getMessage(), 100);
        }

        $provider->update([
            'health_status' => $status,
            'last_health_check_at' => now(),
        ]);
        AuditLogger::log('provider.tested', 'provider', $provider->id, null, ['status' => $status, 'message' => $message]);

        return back()->with('status', "{$provider->name}: {$message}");
    }
}

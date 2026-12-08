<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\ApiKeyType;
use App\Models\ApiService;
use App\Services\Gateway\GatewayService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * API Playground (PRD §8.4): run a real test-mode call through the gateway
 * and show the JSON response. Billed at the listed price exactly like a
 * production call (auto-refunded when the outcome is not billable).
 */
class PlaygroundController extends Controller
{
    public function __construct(private readonly GatewayService $gateway)
    {
    }

    public function index()
    {
        $organisation = Auth::user()->organisation;
        $services = ApiService::where('status', 'enabled')->orderBy('name')->get();
        $hasTestKey = $organisation->apiKeys()
            ->where('type', ApiKeyType::Test->value)
            ->whereNull('revoked_at')
            ->exists();

        return view('dashboard.playground', [
            'organisation' => $organisation,
            'services' => $services,
            'hasTestKey' => $hasTestKey,
            'defaultService' => 'pan-verify',
            'prefill' => $this->prefill('pan-verify'),
        ]);
    }

    public function run(Request $request)
    {
        $organisation = Auth::user()->organisation;

        $data = $request->validate([
            'service' => ['required', 'string', Rule::exists('api_services', 'slug')->where('status', 'enabled')],
            'payload' => ['required', 'string', 'max:20000'],
        ]);

        $service = ApiService::where('slug', $data['service'])->firstOrFail();

        $key = $organisation->apiKeys()
            ->where('type', ApiKeyType::Test->value)
            ->whereNull('revoked_at')
            ->latest('id')
            ->first();
        if ($key === null) {
            return back()->withErrors(['service' => 'Create a test API key first (API Keys → Create test key).'])->withInput();
        }

        $payload = json_decode($data['payload'], true);
        if (! is_array($payload)) {
            return back()->withErrors(['payload' => 'Payload must be valid JSON.'])->withInput();
        }

        if ($service->slug === 'pan-verify') {
            $validator = Validator::make($payload, [
                'pan' => ['required', 'string', 'regex:/^[A-Za-z]{5}[0-9]{4}[A-Za-z]$/'],
                'name_as_per_pan' => ['required', 'string', 'min:3', 'max:128'],
                'date_of_birth' => ['required', 'date_format:d/m/Y'],
                'consent' => ['required', Rule::in([true, false, 'true', 'false', 'Y', 'N', 'y', 'n', 0, 1, '0', '1'])],
                'reason' => ['nullable', 'string', 'max:200'],
            ], [
                'pan.regex' => 'PAN must look like ABCDE1234F.',
                'date_of_birth.date_format' => 'date_of_birth must be dd/mm/yyyy.',
            ]);
            if ($validator->fails()) {
                return back()->withErrors($validator)->withInput();
            }
            $payload['pan'] = strtoupper(trim($payload['pan']));
            $payload['consent'] = filter_var($payload['consent'], FILTER_VALIDATE_BOOLEAN);
        }

        $started = microtime(true);
        [$status, $envelope] = $this->gateway->execute(
            $service,
            $payload,
            $key,
            $organisation,
            $request->ip() ?? 'unknown',
        );
        $elapsedMs = (int) ((microtime(true) - $started) * 1000);

        return view('dashboard.playground', [
            'organisation' => $organisation,
            'services' => ApiService::where('status', 'enabled')->orderBy('name')->get(),
            'hasTestKey' => true,
            'defaultService' => $service->slug,
            'prefill' => json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
            'result' => $envelope,
            'resultStatus' => $status,
            'elapsedMs' => $elapsedMs,
        ]);
    }

    private function prefill(string $slug): string
    {
        if ($slug === 'pan-verify') {
            return json_encode([
                'pan' => 'GUCPS1726M',
                'name_as_per_pan' => 'Ashutosh Singh',
                'date_of_birth' => '30/12/1995',
                'consent' => true,
                'reason' => 'For onboarding customers',
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        }

        return "{}";
    }
}

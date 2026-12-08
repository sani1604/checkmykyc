<?php

namespace App\Http\Controllers\Dashboard;

use App\Models\Webhook;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class WebhookController extends Controller
{
    private const EVENTS = [
        'transaction.success', 'transaction.failed',
        'wallet.low_balance', 'wallet.credited', 'api_key.created',
    ];

    public function index()
    {
        $organisation = Auth::user()->organisation;
        $webhooks = $organisation->webhooks()->latest()->get();

        return view('dashboard.webhooks', [
            'organisation' => $organisation,
            'webhooks' => $webhooks,
            'events' => self::EVENTS,
        ]);
    }

    public function store(Request $request)
    {
        $organisation = Auth::user()->organisation;

        $data = $request->validate([
            'url' => ['required', 'url', 'max:500'],
            'events' => ['required', 'array', 'min:1'],
            'events.*' => ['string', 'in:'.implode(',', self::EVENTS)],
        ]);

        $secret = 'whsec_'.Str::random(40);
        $webhook = $organisation->webhooks()->create([
            'url' => $data['url'],
            'secret' => $secret,
            'events' => $data['events'],
            'status' => 'active',
            'failure_count' => 0,
        ]);

        AuditLogger::log('webhook.created', 'webhook', $webhook->id, null, [
            'url' => $webhook->url, 'events' => $webhook->events,
        ]);

        return back()->with('status', "Webhook created. Signing secret (shown once): {$secret}");
    }

    public function update(Request $request, Webhook $webhook)
    {
        $this->authorizeOrg($webhook);

        $data = $request->validate([
            'events' => ['required', 'array', 'min:1'],
            'events.*' => ['string', 'in:'.implode(',', self::EVENTS)],
            'status' => ['required', 'in:active,paused'],
        ]);

        $old = ['events' => $webhook->events, 'status' => $webhook->status];
        $webhook->update($data);

        AuditLogger::log('webhook.updated', 'webhook', $webhook->id, $old, $data);

        return back()->with('status', 'Webhook updated.');
    }

    public function destroy(Webhook $webhook)
    {
        $this->authorizeOrg($webhook);
        AuditLogger::log('webhook.deleted', 'webhook', $webhook->id, ['url' => $webhook->url], null);
        $webhook->delete();

        return back()->with('status', 'Webhook deleted.');
    }

    public function test(Webhook $webhook)
    {
        $this->authorizeOrg($webhook);

        $payload = json_encode([
            'event' => 'transaction.success',
            'request_id' => 'as_req_'.Str::uuid(),
            'created_at' => now()->toIso8601String(),
        ]);
        $signature = hash_hmac('sha256', $payload, $webhook->secret);

        try {
            $response = Http::withHeaders([
                'X-CheckYourKYC-Signature' => 'sha256='.$signature,
                'Content-Type' => 'application/json',
            ])->timeout(5)->post($webhook->url, json_decode($payload, true));

            $ok = $response->successful();
            $message = "HTTP {$response->status()}";
        } catch (\Throwable $e) {
            $ok = false;
            $message = Str::limit($e->getMessage(), 120);
        }

        $webhook->increment('failure_count', $ok ? 0 : 1);
        if ($ok) {
            $webhook->forceFill(['last_delivery_at' => now(), 'failure_count' => 0])->save();
        }

        return back()->with(
            'status',
            ($ok ? 'Test event delivered — ' : 'Test event failed — ').$message
        );
    }

    private function authorizeOrg(Webhook $webhook): void
    {
        abort_unless($webhook->organisation_id === Auth::user()->organisation_id, 404);
    }
}

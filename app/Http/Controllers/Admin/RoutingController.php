<?php

namespace App\Http\Controllers\Admin;

use App\Models\ProviderApiMapping;
use App\Models\RoutingConfig;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * API Routing screen (PRD §7.5): per-API mode, primary provider,
 * auto-failover and max retries. Every save bumps routing version + audit.
 */
class RoutingController extends Controller
{
    public function index()
    {
        $configs = RoutingConfig::with(['service'])->get()->keyBy('api_service_id');
        $services = \App\Models\ApiService::orderBy('name')->get();
        $mappings = ProviderApiMapping::with(['provider', 'service'])
            ->where('status', 'active')
            ->orderBy('priority')
            ->get()
            ->groupBy('api_service_id');

        return view('admin.routing.index', compact('configs', 'services', 'mappings'));
    }

    public function update(Request $request, int $serviceId)
    {
        $data = $request->validate([
            'mode' => ['required', 'in:priority,manual,weighted,cost_based'],
            'auto_failover' => ['nullable', 'in:0,1'],
            'max_retries' => ['required', 'integer', 'min:0', 'max:5'],
            'primary_mapping_id' => ['nullable', 'integer', 'exists:provider_api_mappings,id'],
        ]);

        $config = RoutingConfig::firstOrCreate(
            ['api_service_id' => $serviceId],
            ['mode' => 'priority', 'auto_failover' => true, 'max_retries' => 2, 'version' => 1]
        );

        $old = $config->only(['mode', 'auto_failover', 'max_retries', 'primary_mapping_id']);
        $config->update([
            'mode' => $data['mode'],
            'auto_failover' => ($data['auto_failover'] ?? '0') === '1',
            'max_retries' => $data['max_retries'],
            'primary_mapping_id' => ($data['primary_mapping_id'] ?? null) ?: null,
            'version' => $config->version + 1,
            'updated_by' => auth()->id(),
        ]);

        AuditLogger::log('routing.updated', 'routing_config', $config->id, $old, [
            'mode' => $config->mode,
            'auto_failover' => $config->auto_failover,
            'max_retries' => $config->max_retries,
            'version' => $config->version,
        ]);

        return back()->with('status', "Routing saved (v{$config->version}) — effective immediately, no deploy needed.");
    }
}

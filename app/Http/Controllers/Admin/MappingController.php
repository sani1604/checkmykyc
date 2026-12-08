<?php

namespace App\Http\Controllers\Admin;

use App\Models\ProviderApiMapping;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

/**
 * Provider Mapping matrix (PRD §7.4): API × provider with inline
 * enable/disable and priority — saved changes bump no deploy, just DB.
 */
class MappingController extends Controller
{
    public function index()
    {
        $mappings = ProviderApiMapping::with(['service', 'provider', 'endpoint'])
            ->orderBy('api_service_id')
            ->orderBy('priority')
            ->get()
            ->groupBy('api_service_id');

        $services = \App\Models\ApiService::orderBy('name')->get();

        return view('admin.mapping.index', compact('mappings', 'services'));
    }

    public function update(Request $request, ProviderApiMapping $mapping)
    {
        $data = $request->validate([
            'status' => ['required', 'in:active,disabled'],
            'priority' => ['required', 'integer', 'min:1', 'max:999'],
        ]);

        $old = $mapping->only(['status', 'priority']);
        $mapping->update($data);
        AuditLogger::log('mapping.updated', 'provider_api_mapping', $mapping->id, $old, $data);

        return back()->with('status', 'Mapping updated — new requests pick it up immediately.');
    }

    /** Toggle active/disabled directly from the matrix. */
    public function toggle(ProviderApiMapping $mapping)
    {
        $old = ['status' => $mapping->status];
        $mapping->update(['status' => $mapping->status === 'active' ? 'disabled' : 'active']);
        AuditLogger::log('mapping.toggled', 'provider_api_mapping', $mapping->id, $old, ['status' => $mapping->status]);

        return back()->with('status', "Mapping {$mapping->provider->code} → {$mapping->service->slug}: {$mapping->status}.");
    }
}

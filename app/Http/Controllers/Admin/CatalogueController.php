<?php

namespace App\Http\Controllers\Admin;

use App\Models\ApiService;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class CatalogueController extends Controller
{
    public function index()
    {
        $services = ApiService::with('category')->orderBy('name')->get();
        $categories = \App\Models\ApiCategory::orderBy('sort_order')->get();

        return view('admin.catalogue.index', compact('services', 'categories'));
    }

    public function update(Request $request, ApiService $service)
    {
        $data = $request->validate([
            'status' => ['required', 'in:enabled,disabled'],
            'base_price' => ['required', 'numeric', 'min:0', 'max:100000'],
        ]);

        $old = $service->only(['status', 'base_price']);
        $service->update($data);
        AuditLogger::log('catalogue.updated', 'api_service', $service->id, $old, $data);

        return back()->with('status', "{$service->name} updated.");
    }
}

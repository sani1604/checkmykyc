<?php

namespace App\Http\Controllers\Admin;

use App\Models\PricingRule;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * Pricing & Markup (PRD §7.6): priority ladder + preview calculator.
 * Resolution order: customer → customer_group → api → default.
 */
class PricingController extends Controller
{
    public function index()
    {
        $rules = PricingRule::with(['service'])->orderBy('scope')->orderBy('priority')->get();
        $services = \App\Models\ApiService::orderBy('name')->get();
        $organisations = \App\Models\Organisation::orderBy('name')->get(['id', 'name']);

        return view('admin.pricing.index', compact('rules', 'services', 'organisations'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'scope' => ['required', 'in:default,category,api,customer_group,customer'],
            'scope_id' => ['nullable', 'integer'],
            'api_service_id' => ['nullable', 'integer', 'exists:api_services,id'],
            'mode' => ['required', 'in:fixed_price,fixed_markup,percent_markup'],
            'value' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'priority' => ['required', 'integer', 'min:1', 'max:1000'],
        ]);

        if ($data['scope'] === 'customer' && empty($data['scope_id'])) {
            return back()->withErrors(['scope_id' => 'Choose the customer for a customer-scoped rule.']);
        }
        if ($data['scope'] === 'api' && empty($data['api_service_id'])) {
            return back()->withErrors(['api_service_id' => 'Choose the API for an api-scoped rule.']);
        }

        $rule = PricingRule::create($data + ['status' => 'active']);
        AuditLogger::log('pricing.created', 'pricing_rule', $rule->id, null, $rule->toArray());

        return back()->with('status', 'Pricing rule created.');
    }

    public function destroy(PricingRule $rule)
    {
        AuditLogger::log('pricing.deleted', 'pricing_rule', $rule->id, $rule->toArray(), null);
        $rule->delete();

        return back()->with('status', 'Pricing rule deleted.');
    }

    /** Preview calculator: what a call would cost under the current ladder. */
    public function preview(Request $request)
    {
        $data = $request->validate([
            'api_service_id' => ['required', 'integer', 'exists:api_services,id'],
            'organisation_id' => ['nullable', 'integer', 'exists:organisations,id'],
        ]);

        $service = \App\Models\ApiService::findOrFail($data['api_service_id']);
        $orgId = $data['organisation_id'] ?? null;

        $now = now();
        $rules = PricingRule::where('status', 'active')
            ->where(fn ($q) => $q->whereNull('valid_from')->orWhere('valid_from', '<=', $now))
            ->where(fn ($q) => $q->whereNull('valid_to')->orWhere('valid_to', '>=', $now))
            ->orderBy('priority')
            ->get();

        $chosen = ($orgId ? $rules->first(fn ($r) => $r->scope === 'customer' && (int) $r->scope_id === (int) $orgId) : null)
            ?? $rules->first(fn ($r) => $r->scope === 'customer_group')
            ?? $rules->first(fn ($r) => $r->api_service_id === $service->id)
            ?? $rules->first(fn ($r) => $r->scope === 'default');

        $base = (float) $service->base_price;
        if ($chosen === null) {
            $price = $base;
            $explanation = "No rule matched — falls back to base price.";
        } else {
            $value = (float) $chosen->value;
            $price = match ($chosen->mode) {
                'fixed_price' => $value,
                'fixed_markup' => $base + $value,
                'percent_markup' => $base * (1 + $value / 100),
                default => $base,
            };
            $explanation = sprintf(
                'Rule #%d (%s, %s %s, priority %d) on base ₹%s',
                $chosen->id, $chosen->scope, $chosen->mode, rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.'),
                $chosen->priority, number_format($base, 2)
            );
        }

        return response()->json([
            'price' => round($price, 2),
            'explanation' => $explanation,
            'rule_id' => $chosen?->id,
        ]);
    }
}

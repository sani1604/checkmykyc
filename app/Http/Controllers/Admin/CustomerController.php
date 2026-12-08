<?php

namespace App\Http\Controllers\Admin;

use App\Models\ApiCategory;
use App\Models\Organisation;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;

/**
 * PRD §7.7 — Customers screen: verify, suspend, permissions,
 * request (rate) limits and IP whitelist per business.
 */
class CustomerController extends Controller
{
    private const SETTINGS = [
        'rate_limit_per_min',
        'verification_status',
        'status',
        'min_balance',
        'low_balance_threshold',
        'allowed_categories',
        'ip_whitelist',
    ];

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $status = $request->query('status');

        $query = Organisation::query()
            ->withCount('users')
            ->with('wallet')
            ->latest();

        if ($q !== '') {
            $query->where(function ($builder) use ($q) {
                $builder->where('name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                    ->orWhere('contact_name', 'like', "%{$q}%");
            });
        }

        if (in_array($status, ['active', 'suspended'], true)) {
            $query->where('status', $status);
        }

        $organisations = $query->paginate(20)->withQueryString();

        return view('admin.customers.index', compact('organisations', 'q', 'status'));
    }

    public function edit(Organisation $organisation)
    {
        return view('admin.customers.edit', [
            'organisation' => $organisation->load('wallet'),
            'categories' => ApiCategory::orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Organisation $organisation)
    {
        // The IP whitelist arrives as a textarea (one entry per line).
        $lines = preg_split('/\R/', (string) $request->input('ip_whitelist', ''));
        $request->merge([
            'ip_whitelist' => array_values(array_filter(array_map('trim', $lines ?: []))),
        ]);

        $data = $request->validate([
            'rate_limit_per_min' => ['required', 'integer', 'min:1', 'max:10000'],
            'verification_status' => ['required', Rule::in(['pending', 'verified', 'rejected'])],
            'status' => ['required', Rule::in(['active', 'suspended'])],
            'min_balance' => ['required', 'numeric', 'min:0'],
            'low_balance_threshold' => ['required', 'numeric', 'min:0'],
            'allowed_categories' => ['nullable', 'array'],
            'allowed_categories.*' => ['integer', Rule::in(ApiCategory::pluck('id')->all())],
            'ip_whitelist' => ['nullable', 'array', 'max:50'],
            'ip_whitelist.*' => ['string', 'max:64', function ($attribute, $value, $fail) {
                $address = explode('/', $value)[0];

                if (filter_var($address, FILTER_VALIDATE_IP) === false) {
                    $fail('IP whitelist entries must be valid IPv4/IPv6 addresses, optionally with a CIDR suffix (e.g. 203.0.113.0/24).');
                }
            }],
        ], [
            'rate_limit_per_min.min' => 'The request limit must be at least 1 request per minute.',
            'rate_limit_per_min.max' => 'The request limit cannot exceed 10,000 requests per minute.',
            'allowed_categories.*.in' => 'One of the selected categories no longer exists.',
        ]);

        // Unchecked boxes / blank whitelist mean "no restriction".
        $data['allowed_categories'] = ! empty($data['allowed_categories'])
            ? array_values($data['allowed_categories'])
            : null;
        $data['ip_whitelist'] = ! empty($data['ip_whitelist'])
            ? $data['ip_whitelist']
            : null;

        $before = $organisation->only(self::SETTINGS);

        $organisation->fill($data);
        $dirty = $organisation->isDirty(self::SETTINGS);

        if ($dirty) {
            $organisation->save();

            AuditLogger::log(
                'customer.updated',
                'organisations',
                $organisation->id,
                $before,
                $organisation->only(self::SETTINGS),
            );

            return redirect()
                ->route('admin.customers.index')
                ->with('status', "Settings saved for {$organisation->name}.");
        }

        return back()->with('status', 'No changes to save.');
    }
}

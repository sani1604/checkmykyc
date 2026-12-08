@extends('layouts.dashboard')

@section('title', 'Pricing & Markup')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Pricing &amp; Markup</h1>
            <p class="mt-1 text-sm text-slate-500">
                Rule ladder: customer → customer_group → api → default (PRD §7.6).
                <span class="text-rose-500">Hidden from operations_manager.</span>
            </p>
        </div>
        <a href="{{ route('admin.overview') }}" class="text-sm font-medium text-indigo-600 hover:underline">← Admin dashboard</a>
    </div>

    @if (session('status'))
        <div class="mb-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-700 ring-1 ring-inset ring-emerald-200">{{ session('status') }}</div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <table class="min-w-full divide-y divide-slate-100 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">#</th>
                        <th class="px-4 py-3">Scope</th>
                        <th class="px-4 py-3">API</th>
                        <th class="px-4 py-3">Mode</th>
                        <th class="px-4 py-3 text-right">Value</th>
                        <th class="px-4 py-3 text-right">Priority</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @forelse ($rules as $rule)
                        <tr>
                            <td class="px-4 py-3 text-slate-400">{{ $rule->id }}</td>
                            <td class="px-4 py-3">
                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-600">{{ $rule->scope }}</span>
                                @if ($rule->scope === 'customer' && $rule->scope_id)
                                    <span class="ml-1 text-xs text-slate-400">org #{{ $rule->scope_id }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-slate-600">{{ $rule->service?->slug ?? ($rule->api_service_id ? '#'.$rule->api_service_id : '—') }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $rule->mode }}</td>
                            <td class="px-4 py-3 text-right font-medium text-slate-800">
                                {{ $rule->mode === 'percent_markup' ? $rule->value.'%' : '₹'.$rule->value }}
                            </td>
                            <td class="px-4 py-3 text-right text-slate-500">{{ $rule->priority }}</td>
                            <td class="px-4 py-3 text-right">
                                <form method="POST" action="{{ route('admin.pricing.destroy', $rule) }}"
                                      onsubmit="return confirm('Delete this pricing rule?')">
                                    @csrf @method('DELETE')
                                    <button class="text-xs font-semibold text-rose-600 hover:underline">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-8 text-center text-sm text-slate-400">No rules — every API bills at its base price.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="space-y-6">
            <form method="POST" action="{{ route('admin.pricing.store') }}" class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                @csrf
                <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">New rule</h2>

                <div class="mt-4 space-y-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-500">Scope</label>
                        <select name="scope" id="pricing-scope" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            @foreach (['default', 'api', 'customer', 'customer_group', 'category'] as $scope)
                                <option value="{{ $scope }}" @selected(old('scope') === $scope)>{{ $scope }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-500">API (for api scope)</label>
                        <select name="api_service_id" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">—</option>
                            @foreach ($services as $s)
                                <option value="{{ $s->id }}" @selected((int) old('api_service_id') === $s->id)>{{ $s->slug }}</option>
                            @endforeach
                        </select>
                        @error('api_service_id')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-500">Customer id (for customer scope)</label>
                        <select name="scope_id" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">—</option>
                            @foreach ($organisations as $org)
                                <option value="{{ $org->id }}" @selected((int) old('scope_id') === $org->id)>{{ $org->name }}</option>
                            @endforeach
                        </select>
                        @error('scope_id')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-slate-500">Mode</label>
                            <select name="mode" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                @foreach (['fixed_price', 'fixed_markup', 'percent_markup'] as $mode)
                                    <option value="{{ $mode }}" @selected(old('mode') === $mode)>{{ $mode }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-500">Value</label>
                            <input type="number" step="0.01" min="0" name="value" value="{{ old('value', 0) }}" required
                                   class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-500">Priority (lower = higher precedence)</label>
                        <input type="number" name="priority" min="1" max="1000" value="{{ old('priority', 10) }}" required
                               class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                    @error('value')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>

                <button class="mt-4 w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">
                    Create rule
                </button>
            </form>

            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Preview calculator</h2>
                <div class="mt-3 space-y-3">
                    <select id="preview-service" class="block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        @foreach ($services as $s)
                            <option value="{{ $s->id }}">{{ $s->name }} (base ₹{{ number_format((float) $s->base_price, 2) }})</option>
                        @endforeach
                    </select>
                    <select id="preview-org" class="block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">— no customer rule —</option>
                        @foreach ($organisations as $org)
                            <option value="{{ $org->id }}">{{ $org->name }}</option>
                        @endforeach
                    </select>
                    <button id="preview-btn" type="button"
                            class="w-full rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                        Calculate price
                    </button>
                    <div id="preview-result" class="hidden rounded-lg bg-slate-900 p-4 text-sm text-slate-100"></div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.getElementById('preview-btn').addEventListener('click', async () => {
            const body = new FormData();
            body.append('api_service_id', document.getElementById('preview-service').value);
            const org = document.getElementById('preview-org').value;
            if (org) body.append('organisation_id', org);
            body.append('_token', '{{ csrf_token() }}');
            const res = await fetch('{{ route('admin.pricing.preview') }}', { method: 'POST', body });
            const data = await res.json();
            const box = document.getElementById('preview-result');
            box.classList.remove('hidden');
            box.innerHTML = '<div class="text-2xl font-bold">₹' + Number(data.price).toFixed(2) + '</div>' +
                '<div class="mt-1 text-xs text-slate-400">' + data.explanation + '</div>';
        });
    </script>
@endsection

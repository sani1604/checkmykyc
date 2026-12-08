@extends('layouts.dashboard')

@section('title', 'API Catalogue')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">API Catalogue</h1>
            <p class="mt-1 text-sm text-slate-500">Every sellable API — enable/disable and base price (PRD §7.3).</p>
        </div>
        <a href="{{ route('admin.overview') }}" class="text-sm font-medium text-indigo-600 hover:underline">← Admin dashboard</a>
    </div>

    @if (session('status'))
        <div class="mb-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-700 ring-1 ring-inset ring-emerald-200">{{ session('status') }}</div>
    @endif

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-100 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-5 py-3">API</th>
                    <th class="px-5 py-3">Category</th>
                    <th class="px-5 py-3">Endpoint</th>
                    <th class="px-5 py-3 text-right">Base price</th>
                    <th class="px-5 py-3">Bill on failure</th>
                    <th class="px-5 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-50">
                @foreach ($services as $service)
                    <tr>
                        <td class="px-5 py-3 font-medium text-slate-800">{{ $service->name }}
                            <code class="ml-1 text-xs text-slate-400">{{ $service->slug }}</code>
                        </td>
                        <td class="px-5 py-3 text-slate-500">{{ $service->category?->name ?? '—' }}</td>
                        <td class="px-5 py-3"><code class="text-xs text-slate-600">{{ $service->method }} {{ $service->endpoint }}</code></td>
                        <td class="px-5 py-3 text-right text-slate-700">₹{{ number_format((float) $service->base_price, 2) }}</td>
                        <td class="px-5 py-3 text-xs text-slate-500">{{ $service->is_billable_on_failure ? 'yes' : 'no' }}</td>
                        <td class="px-5 py-3 text-right">
                            <form method="POST" action="{{ route('admin.catalogue.update', $service) }}" class="flex items-center justify-end gap-2">
                                @csrf @method('PUT')
                                <select name="status" class="rounded-lg border-slate-300 py-1 text-xs shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    <option value="enabled" @selected($service->status === 'enabled')>enabled</option>
                                    <option value="disabled" @selected($service->status === 'disabled')>disabled</option>
                                </select>
                                <input type="number" step="0.01" min="0" name="base_price" value="{{ $service->base_price }}"
                                       class="w-24 rounded-lg border-slate-300 py-1 text-xs shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <button class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-800">Save</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection

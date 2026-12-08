@extends('layouts.dashboard')

@section('title', 'API Logs')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">API Logs</h1>
            <p class="mt-1 text-sm text-slate-500">Redacted request/response payloads — PAN, names and DOB masked (PRD §7.11, §11).</p>
        </div>
        <a href="{{ route('admin.overview') }}" class="text-sm font-medium text-indigo-600 hover:underline">← Admin dashboard</a>
    </div>

    <form method="GET" action="{{ route('admin.logs.index') }}" class="mb-4 flex flex-wrap items-center gap-2">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Search by request_id…"
               class="w-72 rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
        <select name="status" class="rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            <option value="">All statuses</option>
            @foreach (['success', 'business_rejection', 'validation_failed', 'provider_error'] as $s)
                <option value="{{ $s }}" @selected(request('status') === $s)>{{ str_replace('_', ' ', $s) }}</option>
            @endforeach
        </select>
        <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-slate-800">Filter</button>
    </form>

    @if ($selected)
        <div class="mb-6 rounded-xl border border-indigo-200 bg-indigo-50/50 p-5">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-semibold text-indigo-900">Log detail — <code>{{ $selected->request_id }}</code></h2>
                <a href="{{ route('admin.logs.index') }}" class="text-xs font-medium text-indigo-600 hover:underline">close</a>
            </div>
            <div class="mt-3 grid gap-4 lg:grid-cols-2">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-indigo-500">Request (redacted)</p>
                    <pre class="mt-1.5 max-h-72 overflow-auto rounded-lg bg-slate-900 p-3 text-xs text-slate-100">{{ json_encode($selected->request_body, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-indigo-500">Response (redacted)</p>
                    <pre class="mt-1.5 max-h-72 overflow-auto rounded-lg bg-slate-900 p-3 text-xs text-slate-100">{{ json_encode($selected->response_body, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                </div>
            </div>
        </div>
    @endif

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-100 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Request ID</th>
                    <th class="px-4 py-3">Customer</th>
                    <th class="px-4 py-3">API</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">HTTP</th>
                    <th class="px-4 py-3 text-right">Latency</th>
                    <th class="px-4 py-3">When</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-50">
                @forelse ($logs as $log)
                    <tr>
                        <td class="px-4 py-3"><code class="text-[11px] text-slate-600">{{ $log->request_id }}</code></td>
                        <td class="px-4 py-3 text-slate-700">{{ $log->organisation?->name ?? '—' }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $log->service?->slug ?? '—' }}</td>
                        <td class="px-4 py-3">
                            <span class="rounded-full px-2 py-0.5 text-xs font-semibold
                                {{ $log->status === 'success' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                {{ str_replace('_', ' ', $log->status) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right text-slate-600">{{ $log->http_status }}</td>
                        <td class="px-4 py-3 text-right text-slate-500">{{ $log->latency_ms }} ms</td>
                        <td class="px-4 py-3 text-xs text-slate-400">{{ $log->created_at->format('d M, H:i:s') }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.logs.index', ['view' => $log->request_id]) }}"
                               class="text-xs font-semibold text-indigo-600 hover:underline">View payloads</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-10 text-center text-sm text-slate-400">No logs yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $logs->links() }}</div>
@endsection

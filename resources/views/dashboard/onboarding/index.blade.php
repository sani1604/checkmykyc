@extends('layouts.dashboard')

@section('title', 'Client Onboarding')

@section('content')
<div class="mx-auto max-w-5xl space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold text-slate-900">Client KYC Onboarding</h1>
            <p class="text-sm text-slate-500">Onboard your clients through KYC in one guided flow — business details, directors, documents, consent, review.</p>
        </div>
        <a href="{{ route('dashboard.onboarding.create') }}"
           class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">
            + New onboarding
        </a>
    </div>

    @if ($applications->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center">
            <div class="mx-auto flex h-14 w-14 items-center rounded-2xl bg-indigo-50 text-2xl">🪪</div>
            <h2 class="mt-4 text-lg font-semibold text-slate-900">No client applications yet</h2>
            <p class="mx-auto mt-1 max-w-md text-sm text-slate-500">
                Start your first client KYC onboarding — it takes about5 minutes. You can save a draft and come back anytime.
            </p>
            <a href="{{ route('dashboard.onboarding.create') }}"
               class="mt-5 inline-block rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500">
                Start first onboarding →
            </a>
        </div>
    @else
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Client</th>
                        <th class="px-5 py-3">Type</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3">Progress</th>
                        <th class="px-5 py-3">Updated</th>
                        <th class="px-5 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($applications as $app)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5">
                                <div class="font-semibold text-slate-900">{{ $app->client_name }}</div>
                                <div class="text-xs text-slate-500">{{ $app->client_pan }} · {{ $app->public_id }}</div>
                            </td>
                            <td class="px-5 py-3.5 capitalize text-slate-600">{{ str_replace('_', ' ', $app->client_type) }}</td>
                            <td class="px-5 py-3.5">
                                <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $app->status->badgeClass() }}">
                                    {{ $app->status->label() }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5">
                                @if ($app->status->value === 'draft')
                                    <div class="flex items-center gap-2">
                                        <div class="h-1.5 w-24 overflow-hidden rounded-full bg-slate-200">
                                            <div class="h-full rounded-full bg-indigo-500" style="width: {{ ($app->current_step / 5) * 100 }}%"></div>
                                        </div>
                                        <span class="text-xs text-slate-500">step {{ $app->current_step }}/5</span>
                                    </div>
                                @else
                                    <span class="text-xs text-slate-500">{{ $app->directors_count }} people · {{ $app->documents_count }} docs</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-xs text-slate-500">{{ $app->updated_at->diffForHumans() }}</td>
                            <td class="px-5 py-3.5 text-right">
                                @if ($app->status->value === 'draft')
                                    <a href="{{ route('dashboard.onboarding.edit', $app) }}" class="font-semibold text-indigo-600 hover:text-indigo-500">Continue →</a>
                                @else
                                    <a href="{{ route('dashboard.onboarding.show', $app) }}" class="font-semibold text-indigo-600 hover:text-indigo-500">View →</a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div>{{ $applications->links() }}</div>
    @endif
</div>
@endsection

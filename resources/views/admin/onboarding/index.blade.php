@extends('layouts.dashboard')

@section('title', 'Onboarding Reviews')

@section('content')
<div class="mx-auto max-w-6xl space-y-5">
    <div>
        <h1 class="text-xl font-semibold text-slate-900">Client Onboarding Reviews</h1>
        <p class="text-sm text-slate-500">Review KYC onboarding applications submitted by customers.</p>
    </div>

    <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.onboarding.index') }}"
           class="rounded-full px-3.5 py-1.5 text-xs font-bold {{ ! $status ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
            All ({{ $counts->sum() }})
        </a>
        @foreach (\App\Enums\OnboardingStatus::cases() as $s)
            <a href="{{ route('admin.onboarding.index', ['status' => $s->value]) }}"
               class="rounded-full px-3.5 py-1.5 text-xs font-bold {{ $status === $s->value ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                {{ $s->label() }} ({{ $counts[$s->value] ?? 0 }})
            </a>
        @endforeach
    </div>

    @if ($applications->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500">
            No applications {{ $status ? 'with status "'.$status.'"' : '' }} yet.
        </div>
    @else
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Client</th>
                        <th class="px-5 py-3">Organisation</th>
                        <th class="px-5 py-3">Type</th>
                        <th class="px-5 py-3">People / Docs</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3">Submitted</th>
                        <th class="px-5 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($applications as $app)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5">
                                <div class="font-semibold text-slate-900">{{ $app->client_name }}</div>
                                <div class="font-mono text-xs text-slate-500">{{ $app->client_pan }} · {{ $app->public_id }}</div>
                            </td>
                            <td class="px-5 py-3.5 text-slate-600">{{ $app->organisation?->name ?? '—' }}</td>
                            <td class="px-5 py-3.5 capitalize text-slate-600">{{ str_replace('_', ' ', $app->client_type) }}</td>
                            <td class="px-5 py-3.5 text-slate-600">{{ $app->directors_count }} / {{ $app->documents_count }}</td>
                            <td class="px-5 py-3.5">
                                <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $app->status->badgeClass() }}">{{ $app->status->label() }}</span>
                            </td>
                            <td class="px-5 py-3.5 text-xs text-slate-500">{{ optional($app->submitted_at)->format('d M Y, H:i') ?: '—' }}</td>
                            <td class="px-5 py-3.5 text-right">
                                <a href="{{ route('admin.onboarding.show', $app) }}" class="font-semibold text-indigo-600 hover:text-indigo-500">Review →</a>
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

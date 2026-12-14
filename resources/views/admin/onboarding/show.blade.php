@extends('layouts.dashboard')

@section('title', 'Review — '.$application->client_name)

@section('content')
<div class="mx-auto max-w-5xl space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('admin.onboarding.index') }}" class="text-sm font-medium text-slate-500 hover:text-slate-700">← Review queue</a>
        <span class="rounded-full px-3 py-1 text-xs font-bold {{ $application->status->badgeClass() }}">{{ $application->status->label() }}</span>
    </div>

    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-xl font-semibold text-slate-900">{{ $application->client_name }}</h1>
            <p class="mt-1 text-sm text-slate-500">
                {{ $application->public_id }} · {{ $application->organisation?->name }} · by {{ $application->creator?->name ?: '—' }}
                · submitted {{ optional($application->submitted_at)->format('d M Y, H:i') ?: 'not yet' }}
            </p>
        </div>
    </div>

    @if (session('status'))
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
            <ul class="list-inside list-disc space-y-1">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="grid gap-5 lg:grid-cols-3">
        <div class="space-y-5 lg:col-span-2">
            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <h2 class="text-sm font-bold uppercase tracking-wide text-slate-500">Business details</h2>
                <dl class="mt-3 grid gap-x-6 gap-y-2.5 text-sm sm:grid-cols-2">
                    <div><dt class="text-slate-500">PAN / GSTIN</dt><dd class="font-mono font-semibold text-slate-900">{{ $application->client_pan }}{{ $application->gstin ? ' · '.$application->gstin : '' }}</dd></div>
                    <div><dt class="text-slate-500">Registration no.</dt><dd class="font-semibold text-slate-900">{{ $application->incorporation_no ?: '—' }}</dd></div>
                    <div><dt class="text-slate-500">Type / Industry</dt><dd class="font-semibold capitalize text-slate-900">{{ str_replace('_', ' ', $application->client_type) }}{{ $application->industry ? ' · '.$application->industry : '' }}</dd></div>
                    <div><dt class="text-slate-500">Contact</dt><dd class="font-semibold text-slate-900">{{ $application->email }} · {{ $application->mobile }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-slate-500">Address</dt><dd class="font-semibold text-slate-900">{{ $application->address_line }}, {{ $application->city }}, {{ $application->state }} — {{ $application->pincode }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-slate-500">Consent</dt><dd class="font-semibold text-slate-900">Signed by {{ $application->consent_name }} on {{ optional($application->consent_at)->format('d M Y, H:i') }}</dd></div>
                </dl>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <h2 class="text-sm font-bold uppercase tracking-wide text-slate-500">Directors & partners ({{ $application->directors->count() }})</h2>
                <ul class="mt-3 divide-y divide-slate-100 text-sm">
                    @forelse ($application->directors as $d)
                        <li class="flex items-center justify-between py-2.5">
                            <div>
                                <span class="font-semibold text-slate-900">{{ $d->name }}</span>
                                <span class="ml-2 text-xs text-slate-500">{{ $d->designation }} · {{ $d->pan }} · DOB {{ $d->dob->format('d M Y') }}</span>
                            </div>
                            @if ($d->shareholding_percent !== null)
                                <span class="text-xs font-bold text-slate-600">{{ rtrim(rtrim(number_format($d->shareholding_percent, 2), '0'), '.') }}%</span>
                            @endif
                        </li>
                    @empty
                        <li class="py-2 text-slate-500">None.</li>
                    @endforelse
                </ul>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <h2 class="text-sm font-bold uppercase tracking-wide text-slate-500">Documents ({{ $application->documents->count() }})</h2>
                <ul class="mt-3 grid gap-2 text-sm sm:grid-cols-2">
                    @forelse ($application->documents as $doc)
                        <li class="flex items-center justify-between rounded-lg border border-slate-100 bg-slate-50/60 px-3 py-2">
                            <div class="min-w-0">
                                <div class="truncate font-medium text-slate-800">{{ $doc->typeLabel() }}</div>
                                <div class="truncate text-xs text-slate-500">{{ \Illuminate\Support\Str::limit($doc->original_name, 32) }} · {{ round($doc->size / 1024) }} KB</div>
                            </div>
                            <a href="{{ route('admin.onboarding.document', [$application, $doc]) }}"
                               class="ml-2 shrink-0 text-xs font-bold text-indigo-600 hover:underline" target="_blank">Open</a>
                        </li>
                    @empty
                        <li class="text-slate-500">None uploaded.</li>
                    @endforelse
                </ul>
                @if ($missing = $application->missingRequiredDocuments())
                    <p class="mt-3 rounded-lg bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-600">
                        Missing: {{ implode(', ', array_map(fn ($t) => $t->label(), $missing)) }}
                    </p>
                @endif
            </div>
        </div>

        <div class="space-y-5">
            {{-- Review actions --}}
            @if (in_array($application->status->value, ['submitted', 'in_review'], true))
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <h2 class="text-sm font-bold uppercase tracking-wide text-slate-500">Review actions</h2>

                    @if ($application->status->value === 'submitted')
                        <form method="POST" action="{{ route('admin.onboarding.status', $application) }}" class="mt-3">
                            @csrf
                            <input type="hidden" name="action" value="start_review">
                            <button class="w-full rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-500">Start review</button>
                        </form>
                        <p class="mt-2 text-xs text-slate-500">Moves the application into the active review state.</p>
                    @endif

                    @if ($application->status->value === 'in_review')
                        <form method="POST" action="{{ route('admin.onboarding.status', $application) }}" class="mt-4 space-y-3">
                            @csrf
                            <input type="hidden" name="action" value="verify">
                            <button class="w-full rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-500">✓ Verify KYC</button>
                        </form>

                        <form method="POST" action="{{ route('admin.onboarding.status', $application) }}" class="mt-4 space-y-2">
                            @csrf
                            <input type="hidden" name="action" value="query">
                            <label class="text-xs font-bold uppercase tracking-wide text-slate-500">Raise query (notes required)</label>
                            <textarea name="notes" rows="3" required placeholder="What needs clarification?"
                                      class="w-full rounded-lg border-slate-300 text-sm focus:border-orange-400 focus:ring-orange-400"></textarea>
                            <button class="w-full rounded-lg bg-orange-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-orange-500">Send query to client</button>
                        </form>

                        <form method="POST" action="{{ route('admin.onboarding.status', $application) }}" class="mt-4 space-y-2">
                            @csrf
                            <input type="hidden" name="action" value="reject">
                            <label class="text-xs font-bold uppercase tracking-wide text-slate-500">Reject (notes required)</label>
                            <textarea name="notes" rows="2" required placeholder="Reason for rejection"
                                      class="w-full rounded-lg border-slate-300 text-sm focus:border-rose-400 focus:ring-rose-400"></textarea>
                            <button class="w-full rounded-lg border border-rose-300 px-4 py-2.5 text-sm font-semibold text-rose-600 hover:bg-rose-50">Reject application</button>
                        </form>
                    @endif
                </div>
            @endif

            @if (in_array($application->status->value, ['query', 'verified', 'rejected'], true))
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <h2 class="text-sm font-bold uppercase tracking-wide text-slate-500">Review outcome</h2>
                    @if ($application->review_notes)
                        <p class="mt-2 text-sm text-slate-700">{{ $application->review_notes }}</p>
                    @endif
                    <p class="mt-2 text-xs text-slate-500">
                        @if ($application->reviewed_by)
                            By {{ $application->reviewer?->name }} on {{ optional($application->reviewed_at)->format('d M Y, H:i') }}
                        @else
                            Awaiting review.
                        @endif
                    </p>
                </div>
            @endif

            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <h2 class="text-sm font-bold uppercase tracking-wide text-slate-500">Activity</h2>
                <ol class="mt-4 space-y-3.5 border-l border-slate-200 pl-4">
                    @foreach ($application->events as $event)
                        <li class="relative">
                            <span class="absolute -left-[22px] top-1.5 h-2.5 w-2.5 rounded-full border-2 border-white bg-indigo-500"></span>
                            <div class="text-sm font-semibold text-slate-800">{{ $event->label() }}</div>
                            @if ($event->notes)<div class="text-xs text-slate-500">{{ $event->notes }}</div>@endif
                            <div class="text-[11px] text-slate-400">{{ $event->created_at->format('d M Y, H:i') }}
                                @if ($event->actor) · {{ $event->actor_type === 'admin' ? $event->actor->name.' (staff)' : $event->actor->name }}@endif
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>
    </div>
</div>
@endsection

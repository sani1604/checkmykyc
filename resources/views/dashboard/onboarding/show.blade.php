@extends('layouts.dashboard')

@section('title', $application->client_name.' — KYC Onboarding')

@section('content')
<div class="mx-auto max-w-4xl space-y-6">
    <a href="{{ route('dashboard.onboarding.index') }}" class="text-sm font-medium text-slate-500 hover:text-slate-700">← All onboarding applications</a>

    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <div class="flex items-center gap-3">
                <h1 class="text-xl font-semibold text-slate-900">{{ $application->client_name }}</h1>
                <span class="rounded-full px-3 py-1 text-xs font-bold {{ $application->status->badgeClass() }}">
                    {{ $application->status->label() }}
                </span>
            </div>
            <p class="mt-1 text-sm text-slate-500">
                {{ $application->public_id }} · {{ str_replace('_', ' ', $application->client_type) }} · submitted {{ optional($application->submitted_at)->format('d M Y, H:i') ?: 'not yet' }}
            </p>
        </div>
        @if ($application->status->value === 'draft')
            <a href="{{ route('dashboard.onboarding.edit', $application) }}"
               class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Continue application →</a>
        @endif
    </div>

    @if (session('status'))
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
            <ul class="list-inside list-disc space-y-1">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    {{-- Query banner --}}
    @if ($application->status->value === 'query')
        <div class="rounded-2xl border border-orange-300 bg-orange-50 p-5">
            <h2 class="font-semibold text-orange-900">⚠ Query raised by our review team</h2>
            <p class="mt-1 text-sm text-orange-800">{{ $application->review_notes }}</p>
            <form method="POST" action="{{ route('dashboard.onboarding.resubmit', $application) }}" class="mt-4">
                @csrf
                <textarea name="response" rows="2" required placeholder="Your response to the query…"
                          class="w-full rounded-lg border-orange-200 text-sm focus:border-orange-400 focus:ring-orange-400"></textarea>
                <button class="mt-2 rounded-lg bg-orange-600 px-4 py-2 text-sm font-semibold text-white hover:bg-orange-500">Respond & resubmit</button>
            </form>
        </div>
    @endif

    {{-- Progress stepper --}}
    <ol class="flex overflow-hidden rounded-xl border border-slate-200 bg-white text-center text-[11px] font-semibold">
        @foreach ($steps as $num => $label)
            @php
                $done = $application->current_step > $num || $application->status->value !== 'draft';
                $current = $application->status->value === 'draft' && $application->current_step === $num;
            @endphp
            <li class="flex-1 border-r border-slate-100 px-2 py-3 last:border-r-0 {{ $done ? 'bg-emerald-50 text-emerald-700' : ($current ? 'bg-indigo-50 text-indigo-700' : 'text-slate-400') }}">
                <span class="mx-auto flex h-5 w-5 items-center justify-center rounded-full text-[10px] font-bold
                    {{ $done ? 'bg-emerald-500 text-white' : ($current ? 'bg-indigo-600 text-white' : 'bg-slate-200 text-slate-500') }}">
                    {{ $done ? '✓' : $num }}
                </span>
                <span class="mt-1 block leading-tight">{{ $label }}</span>
            </li>
        @endforeach
    </ol>

    <div class="grid gap-6 lg:grid-cols-5">
        <div class="space-y-5 lg:col-span-3">
            {{-- Summary --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <h2 class="text-sm font-bold uppercase tracking-wide text-slate-500">Business details</h2>
                <dl class="mt-3 grid gap-x-6 gap-y-2.5 text-sm sm:grid-cols-2">
                    <div><dt class="text-slate-500">PAN</dt><dd class="font-mono font-semibold text-slate-900">{{ $application->client_pan }}</dd></div>
                    <div><dt class="text-slate-500">GSTIN</dt><dd class="font-mono font-semibold text-slate-900">{{ $application->gstin ?: '—' }}</dd></div>
                    <div><dt class="text-slate-500">Registration no.</dt><dd class="font-semibold text-slate-900">{{ $application->incorporation_no ?: '—' }}</dd></div>
                    <div><dt class="text-slate-500">Industry</dt><dd class="font-semibold text-slate-900">{{ $application->industry ?: '—' }}</dd></div>
                    <div><dt class="text-slate-500">Contact</dt><dd class="font-semibold text-slate-900">{{ $application->email }}</dd></div>
                    <div><dt class="text-slate-500">Mobile</dt><dd class="font-semibold text-slate-900">{{ $application->mobile }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-slate-500">Address</dt><dd class="font-semibold text-slate-900">{{ $application->address_line }}, {{ $application->city }}, {{ $application->state }} — {{ $application->pincode }}</dd></div>
                </dl>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <h2 class="text-sm font-bold uppercase tracking-wide text-slate-500">Directors & partners</h2>
                <ul class="mt-3 divide-y divide-slate-100 text-sm">
                    @forelse ($application->directors as $d)
                        <li class="flex items-center justify-between py-2.5">
                            <div>
                                <span class="font-semibold text-slate-900">{{ $d->name }}</span>
                                <span class="ml-2 text-xs text-slate-500">{{ $d->designation }} · {{ $d->pan }} · b. {{ $d->dob->format('d M Y') }}</span>
                            </div>
                            @if ($d->shareholding_percent !== null)
                                <span class="text-xs font-bold text-slate-600">{{ rtrim(rtrim(number_format($d->shareholding_percent, 2), '0'), '.') }}%</span>
                            @endif
                        </li>
                    @empty
                        <li class="py-2 text-slate-500">Not added yet.</li>
                    @endforelse
                </ul>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <h2 class="text-sm font-bold uppercase tracking-wide text-slate-500">Documents</h2>
                <ul class="mt-3 grid gap-2 text-sm sm:grid-cols-2">
                    @forelse ($application->documents as $doc)
                        <li class="flex items-center justify-between rounded-lg border border-slate-100 bg-slate-50/60 px-3 py-2">
                            <div class="min-w-0">
                                <div class="truncate font-medium text-slate-800">{{ $doc->typeLabel() }}</div>
                                <div class="truncate text-xs text-slate-500">{{ \Illuminate\Support\Str::limit($doc->original_name, 30) }}</div>
                            </div>
                            <a href="{{ route('dashboard.onboarding.document', [$application, $doc]) }}"
                               class="ml-2 shrink-0 text-xs font-bold text-indigo-600 hover:underline" target="_blank">View</a>
                        </li>
                    @empty
                        <li class="text-slate-500">No documents uploaded yet.</li>
                    @endforelse
                </ul>
            </div>
        </div>

        <div class="space-y-5 lg:col-span-2">
            {{-- Timeline --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <h2 class="text-sm font-bold uppercase tracking-wide text-slate-500">Activity timeline</h2>
                <ol class="mt-4 space-y-4 border-l border-slate-200 pl-4">
                    @foreach ($application->events as $event)
                        <li class="relative">
                            <span class="absolute -left-[23px] top-1.5 h-3 w-3 rounded-full border-2 border-white
                                {{ $event->event === 'verified' ? 'bg-emerald-500' : ($event->event === 'rejected' || $event->event === 'query_raised' ? 'bg-rose-500' : 'bg-indigo-500') }}"></span>
                            <div class="text-sm font-semibold text-slate-800">{{ $event->label() }}</div>
                            @if ($event->notes)
                                <div class="mt-0.5 text-xs text-slate-500">{{ $event->notes }}</div>
                            @endif
                            <div class="mt-0.5 text-[11px] text-slate-400">
                                {{ $event->created_at->format('d M Y, H:i') }}
                                @if ($event->actor) · {{ $event->actor_type === 'admin' ? 'CheckYourKYC team' : $event->actor->name }}@endif
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>

            @if ($application->status->value === 'verified')
                <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5 text-center">
                    <div class="text-3xl">🎉</div>
                    <h2 class="mt-2 font-bold text-emerald-900">KYC verified</h2>
                    <p class="mt-1 text-sm text-emerald-700">This client is fully onboarded. Verified on {{ optional($application->reviewed_at)->format('d M Y') }}.</p>
                </div>
            @endif
            @if ($application->status->value === 'rejected')
                <div class="rounded-2xl border border-rose-200 bg-rose-50 p-5">
                    <h2 class="font-bold text-rose-900">Application rejected</h2>
                    <p class="mt-1 text-sm text-rose-700">{{ $application->review_notes ?: 'Contact support for details.' }}</p>
                </div>
            @endif

            @if ($application->status->value === 'draft')
                <form method="POST" action="{{ route('dashboard.onboarding.destroy', $application) }}"
                      onsubmit="return confirm('Discard this draft application? This cannot be undone.')">
                    @csrf @method('DELETE')
                    <button class="w-full rounded-lg border border-rose-200 px-4 py-2.5 text-sm font-semibold text-rose-600 hover:bg-rose-50">
                        Discard draft
                    </button>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection

@extends('layouts.dashboard')

@section('title', 'New Client Onboarding')

@section('content')
@php
    $stepTitles = $steps;
    $isDraftResume = $application && $application->status->value === 'draft';
@endphp
<div class="mx-auto max-w-3xl space-y-6">
    <div>
        <a href="{{ route('dashboard.onboarding.index') }}" class="text-sm font-medium text-slate-500 hover:text-slate-700">← All onboarding applications</a>
        <h1 class="mt-2 text-xl font-semibold text-slate-900">
            {{ $isDraftResume ? $application->client_name : 'New client KYC onboarding' }}
        </h1>
        <p class="text-sm text-slate-500">Step {{ $step }} of 5 — {{ $stepTitles[$step] }}</p>
    </div>

    {{-- Stepper --}}
    <ol class="flex items-center gap-0 overflow-hidden rounded-xl border border-slate-200 bg-white">
        @foreach ($stepTitles as $num => $label)
            @php
                $state = $num < $step ? 'done' : ($num === $step ? 'current' : 'todo');
                $reached = $application ? $num <= $application->current_step : $num === 1;
            @endphp
            <li class="flex-1 border-r border-slate-100 px-3 py-3 text-center last:border-r-0
                {{ $state === 'current' ? 'bg-indigo-50' : ($state === 'done' ? 'bg-emerald-50/50' : '') }}">
                @if ($reached && $state !== 'current')
                    <a href="{{ $application ? route('dashboard.onboarding.edit', ['application' => $application, 'step' => $num]) : '#' }}"
                       class="block {{ $state === 'done' ? 'text-emerald-700' : 'text-slate-400' }}">
                @else
                    <span class="block {{ $state === 'current' ? 'text-indigo-700' : 'text-slate-400' }}">
                @endif
                    <span class="mx-auto flex h-6 w-6 items-center justify-center rounded-full text-xs font-bold
                        {{ $state === 'done' ? 'bg-emerald-500 text-white' : ($state === 'current' ? 'bg-indigo-600 text-white' : 'bg-slate-200 text-slate-500') }}">
                        {{ $state === 'done' ? '✓' : $num }}
                    </span>
                    <span class="mt-1 block text-[11px] font-semibold leading-tight">{{ $label }}</span>
                @if ($reached && $state !== 'current')
                    </a>
                @else
                    </span>
                @endif
            </li>
        @endforeach
    </ol>

    @if (session('status'))
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
            <ul class="list-inside list-disc space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        {{-- STEP 1: Business details --}}
        @if ($step === 1)
            <form method="POST" action="{{ $application ? route('dashboard.onboarding.update', $application) : route('dashboard.onboarding.store') }}">
                @csrf
                @if ($application) @method('PUT') @endif
                <input type="hidden" name="step" value="1">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-sm font-medium text-slate-700">Client legal name *</label>
                        <input name="client_name" value="{{ old('client_name', $application?->client_name) }}" required
                               class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                               placeholder="Acme Industries Pvt Ltd">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Client type *</label>
                        <select name="client_type" required class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                            @foreach (['company' => 'Private / Public Limited Company', 'llp' => 'LLP', 'partnership' => 'Partnership firm', 'proprietorship' => 'Proprietorship'] as $v => $l)
                                <option value="{{ $v }}" @selected(old('client_type', $application?->client_type) === $v)>{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">PAN (of entity) *</label>
                        <input name="client_pan" value="{{ old('client_pan', $application?->client_pan) }}" required maxlength="10"
                               pattern="[A-Z]{5}[0-9]{4}[A-Z]" title="Format: ABCDE1234F"
                               class="w-full rounded-lg border-slate-300 font-mono uppercase text-sm focus:border-indigo-500 focus:ring-indigo-500"
                               placeholder="ABCDE1234F">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">GSTIN (optional)</label>
                        <input name="gstin" value="{{ old('gstin', $application?->gstin) }}" maxlength="15"
                               class="w-full rounded-lg border-slate-300 font-mono uppercase text-sm focus:border-indigo-500 focus:ring-indigo-500"
                               placeholder="07AAAAA0000A1Z5">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">CIN / Registration no. (optional)</label>
                        <input name="incorporation_no" value="{{ old('incorporation_no', $application?->incorporation_no) }}"
                               class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                               placeholder="U74999UP2020PTC123456">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Industry (optional)</label>
                        <input name="industry" value="{{ old('industry', $application?->industry) }}"
                               class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                               placeholder="Manufacturing">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Contact email *</label>
                        <input type="email" name="email" value="{{ old('email', $application?->email) }}" required
                               class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Mobile *</label>
                        <input name="mobile" value="{{ old('mobile', $application?->mobile) }}" required
                               class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                               placeholder="+91 98765 43210">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-sm font-medium text-slate-700">Registered address *</label>
                        <input name="address_line" value="{{ old('address_line', $application?->address_line) }}" required
                               class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                               placeholder="H-Block, Sector 63, Noida">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">City *</label>
                        <input name="city" value="{{ old('city', $application?->city) }}" required
                               class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700">State *</label>
                            <input name="state" value="{{ old('state', $application?->state) }}" required
                                   class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700">PIN code *</label>
                            <input name="pincode" value="{{ old('pincode', $application?->pincode) }}" required maxlength="10"
                                   class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                        </div>
                    </div>
                </div>
                <div class="mt-6 flex justify-end">
                    <button class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500">
                        Save & continue →
                    </button>
                </div>
            </form>
        @endif

        {{-- STEP 2: Directors & partners --}}
        @if ($step === 2)
            <form method="POST" action="{{ route('dashboard.onboarding.update', $application) }}" x-data="directorGrid()">
                @csrf @method('PUT')
                <input type="hidden" name="step" value="2">
                <p class="mb-4 text-sm text-slate-500">
                    Add every director, partner or proprietor. Shareholding must total max100%.
                </p>
                <div class="space-y-3">
                    <template x-for="(row, i) in rows" :key="i">
                        <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-4">
                            <div class="mb-3 flex items-center justify-between">
                                <span class="text-xs font-bold uppercase tracking-wide text-slate-500" x-text="'Person ' + (i + 1)"></span>
                                <button type="button" x-show="rows.length > 1" x-on:click="rows.splice(i, 1)"
                                        class="text-xs font-semibold text-rose-600 hover:text-rose-500">Remove</button>
                            </div>
                            <div class="grid gap-3 sm:grid-cols-2">
                                <input :name="`directors[${i}][name]`" x-model="row.name" required placeholder="Full name (as per PAN)"
                                       class="rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <input :name="`directors[${i}][pan]`" x-model="row.pan" required maxlength="10" placeholder="PAN (ABCDE1234F)"
                                       class="rounded-lg border-slate-300 font-mono uppercase text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <input type="date" :name="`directors[${i}][dob]`" x-model="row.dob" required
                                       class="rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <input :name="`directors[${i}][designation]`" x-model="row.designation" required placeholder="Designation (Director / Partner)"
                                       class="rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <input type="number" step="0.01" min="0" max="100" :name="`directors[${i}][shareholding_percent]`" x-model="row.share"
                                       placeholder="Shareholding % (optional)"
                                       class="rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                            </div>
                        </div>
                    </template>
                </div>
                <div class="mt-3 flex items-center justify-between">
                    <button type="button" x-on:click="rows.push({ name: '', pan: '', dob: '', designation: 'Director', share: '' })"
                            class="rounded-lg border border-dashed border-slate-300 px-4 py-2 text-sm font-semibold text-slate-600 hover:border-indigo-400 hover:text-indigo-600">
                        + Add person
                    </button>
                    <span class="text-xs font-semibold text-slate-500" x-text="'Total shareholding: ' + total() + '%'"></span>
                </div>
                <div class="mt-6 flex justify-between">
                    <a href="{{ route('dashboard.onboarding.edit', ['application' => $application, 'step' => 1]) }}"
                       class="rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50">← Back</a>
                    <button class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500">Save & continue →</button>
                </div>
            </form>
            @php
                $seed = collect($directors ?? [])->map(fn ($d) => [
                    'name' => $d->name,
                    'pan' => $d->pan,
                    'dob' => optional($d->dob)->format('Y-m-d'),
                    'designation' => $d->designation,
                    'share' => $d->shareholding_percent,
                ])->values()->all();
            @endphp
            <script>
                function directorGrid() {
                    const seed = @json($seed);
                    return {
                        rows: seed.length ? seed : [{ name: '', pan: '', dob: '', designation: 'Director', share: '' }],
                        total() { return this.rows.reduce((s, r) => s + (parseFloat(r.share) || 0), 0).toFixed(2).replace(/\.00$/, ''); },
                    };
                }
            </script>
        @endif

        {{-- STEP 3: Documents --}}
        @if ($step === 3)
            <form method="POST" action="{{ route('dashboard.onboarding.update', $application) }}" enctype="multipart/form-data">
                @csrf @method('PUT')
                <input type="hidden" name="step" value="3">
                <p class="mb-4 text-sm text-slate-500">
                    Upload clear scans (PDF/JPG/PNG, max5 MB each). Required documents depend on the client type.
                </p>
                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach ($docTypes as $type)
                        @php
                            $required = $type->isRequiredFor($application->client_type);
                            $existing = $documents->firstWhere('doc_type', $type->value);
                        @endphp
                        @if ($required || $existing)
                            <div class="rounded-xl border {{ $existing ? 'border-emerald-200 bg-emerald-50/40' : 'border-slate-200' }} p-4">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <div class="text-sm font-semibold text-slate-800">
                                            {{ $type->label() }}
                                            @if ($required)<span class="text-rose-500">*</span>@endif
                                        </div>
                                        <p class="mt-0.5 text-xs text-slate-500">PDF/JPG/PNG · ≤5 MB</p>
                                    </div>
                                    @if ($existing)
                                        <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[11px] font-bold text-emerald-700">✓ Uploaded</span>
                                    @endif
                                </div>
                                <div class="mt-3">
                                    @if ($existing)
                                        <a href="{{ route('dashboard.onboarding.document', [$application, $existing]) }}"
                                           class="text-xs font-semibold text-indigo-600 hover:underline" target="_blank">
                                            View {{ \Illuminate\Support\Str::limit($existing->original_name, 28) }}
                                        </a>
                                        <label class="ml-3 cursor-pointer text-xs font-semibold text-slate-500 hover:text-slate-700">
                                            Replace <input type="file" name="documents[{{ $type->value }}]" accept=".pdf,.jpg,.jpeg,.png" class="hidden">
                                        </label>
                                    @else
                                        <input type="file" name="documents[{{ $type->value }}]" accept=".pdf,.jpg,.jpeg,.png"
                                               class="block w-full text-xs text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100">
                                    @endif
                                </div>
                            </div>
                        @endif
                    @endforeach
                </div>
                <div class="mt-6 flex justify-between">
                    <a href="{{ route('dashboard.onboarding.edit', ['application' => $application, 'step' => 2]) }}"
                       class="rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50">← Back</a>
                    <button class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500">Save & continue →</button>
                </div>
            </form>
        @endif

        {{-- STEP 4: Consent --}}
        @if ($step === 4)
            <form method="POST" action="{{ route('dashboard.onboarding.update', $application) }}">
                @csrf @method('PUT')
                <input type="hidden" name="step" value="4">
                <div class="space-y-4 text-sm text-slate-700">
                    <label class="flex gap-3 rounded-xl border border-slate-200 p-4 hover:border-indigo-300">
                        <input type="checkbox" name="consent_verify" value="1" @checked(old('consent_verify')) required class="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                        <span>I consent to CheckYourKYC and its verification partners fetching and verifying the PAN, GSTIN and incorporation details submitted above from official sources (income-tax, GST and MCA databases).</span>
                    </label>
                    <label class="flex gap-3 rounded-xl border border-slate-200 p-4 hover:border-indigo-300">
                        <input type="checkbox" name="consent_declaration" value="1" @checked(old('consent_declaration')) required class="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                        <span>I declare that the information and documents provided are true, complete and up to date, and that I am authorised to submit this application on behalf of the client.</span>
                    </label>
                    <label class="flex gap-3 rounded-xl border border-slate-200 p-4 hover:border-indigo-300">
                        <input type="checkbox" name="consent_authority" value="1" @checked(old('consent_authority')) required class="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                        <span>I authorise the client's directors/partners to be contacted for clarification, and understand that false information may lead to rejection of the application.</span>
                    </label>
                    <div>
                        <label class="mb-1 block font-medium text-slate-700">Full name of authorised signatory *</label>
                        <input name="consent_name" value="{{ old('consent_name', $application?->consent_name) }}" required
                               class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                               placeholder="Type your full name as digital signature">
                        <p class="mt-1 text-xs text-slate-500">By typing your name you sign this declaration electronically, dated {{ now()->format('d M Y') }}.</p>
                    </div>
                </div>
                <div class="mt-6 flex justify-between">
                    <a href="{{ route('dashboard.onboarding.edit', ['application' => $application, 'step' => 3]) }}"
                       class="rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50">← Back</a>
                    <button class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500">Save & continue →</button>
                </div>
            </form>
        @endif

        {{-- STEP 5: Review & submit --}}
        @if ($step === 5)
            @php
                $dirs = $application->directors;
                $docs = $application->documents;
            @endphp
            <div class="space-y-5">
                <div class="rounded-xl border border-slate-200">
                    <div class="flex items-center justify-between border-b border-slate-100 bg-slate-50 px-4 py-2.5">
                        <span class="text-sm font-semibold text-slate-700">Business details</span>
                        <a href="{{ route('dashboard.onboarding.edit', ['application' => $application, 'step' => 1]) }}" class="text-xs font-semibold text-indigo-600">Edit</a>
                    </div>
                    <dl class="grid gap-x-6 gap-y-2 px-4 py-4 text-sm sm:grid-cols-2">
                        <div><dt class="text-slate-500">Client</dt><dd class="font-medium text-slate-900">{{ $application->client_name }}</dd></div>
                        <div><dt class="text-slate-500">Type</dt><dd class="font-medium capitalize text-slate-900">{{ str_replace('_', ' ', $application->client_type) }}</dd></div>
                        <div><dt class="text-slate-500">PAN / GSTIN</dt><dd class="font-mono font-medium text-slate-900">{{ $application->client_pan }}{{ $application->gstin ? ' · '.$application->gstin : '' }}</dd></div>
                        <div><dt class="text-slate-500">Contact</dt><dd class="font-medium text-slate-900">{{ $application->email }} · {{ $application->mobile }}</dd></div>
                        <div class="sm:col-span-2"><dt class="text-slate-500">Address</dt><dd class="font-medium text-slate-900">{{ $application->address_line }}, {{ $application->city }}, {{ $application->state }} — {{ $application->pincode }}</dd></div>
                    </dl>
                </div>

                <div class="rounded-xl border border-slate-200">
                    <div class="flex items-center justify-between border-b border-slate-100 bg-slate-50 px-4 py-2.5">
                        <span class="text-sm font-semibold text-slate-700">Directors & partners ({{ $dirs->count() }})</span>
                        <a href="{{ route('dashboard.onboarding.edit', ['application' => $application, 'step' => 2]) }}" class="text-xs font-semibold text-indigo-600">Edit</a>
                    </div>
                    <ul class="divide-y divide-slate-100 px-4 text-sm">
                        @forelse ($dirs as $d)
                            <li class="flex items-center justify-between py-2.5">
                                <div>
                                    <span class="font-medium text-slate-900">{{ $d->name }}</span>
                                    <span class="ml-2 text-xs text-slate-500">{{ $d->designation }} · {{ $d->pan }} · DOB {{ $d->dob->format('d M Y') }}</span>
                                </div>
                                @if ($d->shareholding_percent !== null)
                                    <span class="text-xs font-semibold text-slate-600">{{ rtrim(rtrim(number_format($d->shareholding_percent, 2), '0'), '.') }}%</span>
                                @endif
                            </li>
                        @empty
                            <li class="py-3 text-slate-500">No people added.</li>
                        @endforelse
                    </ul>
                </div>

                <div class="rounded-xl border border-slate-200">
                    <div class="flex items-center justify-between border-b border-slate-100 bg-slate-50 px-4 py-2.5">
                        <span class="text-sm font-semibold text-slate-700">Documents ({{ $docs->count() }} uploaded)</span>
                        <a href="{{ route('dashboard.onboarding.edit', ['application' => $application, 'step' => 3]) }}" class="text-xs font-semibold text-indigo-600">Edit</a>
                    </div>
                    <ul class="grid gap-2 px-4 py-4 text-sm sm:grid-cols-2">
                        @foreach ($application->requiredDocuments() as $type)
                            @php $doc = $docs->firstWhere('doc_type', $type->value); @endphp
                            <li class="flex items-center gap-2">
                                <span class="flex h-5 w-5 items-center justify-center rounded-full text-[10px] font-bold {{ $doc ? 'bg-emerald-500 text-white' : 'bg-rose-100 text-rose-600' }}">{{ $doc ? '✓' : '!' }}</span>
                                <span class="{{ $doc ? 'text-slate-700' : 'font-semibold text-rose-600' }}">{{ $type->label() }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>

                @php $missing = $application->missingRequiredDocuments(); @endphp
                @if ($missing)
                    <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700">
                        Missing required documents: {{ implode(', ', array_map(fn ($t) => $t->label(), $missing)) }}
                        — <a href="{{ route('dashboard.onboarding.edit', ['application' => $application, 'step' => 3]) }}" class="underline">upload now</a>
                    </div>
                @endif

                <div class="rounded-xl border border-indigo-100 bg-indigo-50/60 px-4 py-3 text-xs text-slate-600">
                    Consent signed by <strong>{{ $application->consent_name }}</strong> on {{ optional($application->consent_at)->format('d M Y, H:i') }}.
                    On submit, our verification team reviews the application within <strong>1 business day</strong>.
                </div>

                <div class="flex justify-between">
                    <a href="{{ route('dashboard.onboarding.edit', ['application' => $application, 'step' => 4]) }}"
                       class="rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50">← Back</a>
                    <form method="POST" action="{{ route('dashboard.onboarding.submit', $application) }}" class="inline">
                        @csrf
                        <button @disabled(count($missing) > 0)
                                class="rounded-lg bg-emerald-600 px-6 py-2.5 text-sm font-semibold text-white hover:bg-emerald-500 disabled:cursor-not-allowed disabled:bg-slate-300">
                            Submit for review →
                        </button>
                    </form>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection

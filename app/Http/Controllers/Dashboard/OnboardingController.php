<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\OnboardingDocType;
use App\Enums\OnboardingStatus;
use App\Http\Controllers\Controller;
use App\Models\OnboardingApplication;
use App\Models\OnboardingDirector;
use App\Models\OnboardingDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Client KYC onboarding wizard — business details → directors →
 * documents → consent → review/submit, with status tracking.
 */
class OnboardingController extends Controller
{
    private const STEPS = [
        1 => 'Business details',
        2 => 'Directors & partners',
        3 => 'Documents',
        4 => 'Consent & declaration',
        5 => 'Review & submit',
    ];

    public function index(Request $request)
    {
        $applications = OnboardingApplication::where('organisation_id', $request->user()->organisation_id)
            ->withCount('directors', 'documents')
            ->latest('id')
            ->paginate(10);

        return view('dashboard.onboarding.index', compact('applications'));
    }

    public function create()
    {
        return view('dashboard.onboarding.wizard', [
            'step' => 1,
            'steps' => self::STEPS,
            'application' => null,
            'docTypes' => OnboardingDocType::cases(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'client_name' => ['required', 'string', 'max:160'],
            'client_type' => ['required', Rule::in(['company', 'llp', 'partnership', 'proprietorship'])],
            'client_pan' => ['required', 'string', 'size:10', 'regex:/^[A-Z]{5}[0-9]{4}[A-Z]$/'],
            'gstin' => ['nullable', 'string', 'size:15', 'regex:/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/'],
            'incorporation_no' => ['nullable', 'string', 'max:60'],
            'industry' => ['nullable', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:160'],
            'mobile' => ['required', 'string', 'max:20', 'regex:/^[+0-9 ]{8,20}$/'],
            'address_line' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:80'],
            'state' => ['required', 'string', 'max:80'],
            'pincode' => ['required', 'string', 'max:10'],
        ]);

        $application = OnboardingApplication::create([
            ...$data,
            'organisation_id' => $request->user()->organisation_id,
            'created_by' => $request->user()->id,
            'status' => OnboardingStatus::Draft,
            'current_step' => 2,
        ]);
        $application->logEvent('created', 'Business details saved', 'user', $request->user()->id);

        return redirect()
            ->route('dashboard.onboarding.edit', $application)
            ->with('status', 'Business details saved — continue to directors & partners.');
    }

    public function edit(Request $request, OnboardingApplication $application)
    {
        $this->authorizeOrg($request, $application);

        if (! $application->isEditable()) {
            return redirect()->route('dashboard.onboarding.show', $application);
        }

        $step = max(1, min(5, (int) $request->query('step', $application->current_step)));
        if ($step > $application->current_step) {
            $step = $application->current_step;
        }

        return view('dashboard.onboarding.wizard', [
            'step' => $step,
            'steps' => self::STEPS,
            'application' => $application,
            'docTypes' => OnboardingDocType::cases(),
            'directors' => $application->directors()->get(),
            'documents' => $application->documents()->get(),
        ]);
    }

    public function update(Request $request, OnboardingApplication $application)
    {
        $this->authorizeOrg($request, $application);

        if (! $application->isEditable()) {
            return redirect()->route('dashboard.onboarding.show', $application);
        }

        $step = (int) $request->input('step');

        match ($step) {
            2 => $this->saveDirectors($request, $application),
            3 => $this->saveDocuments($request, $application),
            4 => $this->saveConsent($request, $application),
            default => abort(422, 'Unknown step'),
        };

        if ($step === 2) {
            $application->update(['current_step' => max($application->current_step, 3)]);
        } elseif ($step === 3) {
            $application->update(['current_step' => max($application->current_step, 4)]);
        } elseif ($step === 4) {
            $application->update(['current_step' => max($application->current_step, 5)]);
        }

        $application->logEvent('step_completed', 'Step '.$step.' ('.self::STEPS[$step].') saved', 'user', $request->user()->id);

        $next = min(5, $step + 1);

        return redirect()
            ->route('dashboard.onboarding.edit', ['application' => $application, 'step' => $next])
            ->with('status', 'Saved — step '.self::STEPS[$next].' next.');
    }

    public function submit(Request $request, OnboardingApplication $application)
    {
        $this->authorizeOrg($request, $application);

        if ($application->status !== OnboardingStatus::Draft || ! $application->isFullyPrepared()) {
            return back()->withErrors(['submit' => 'Complete all steps before submitting.']);
        }

        if ($missing = $application->missingRequiredDocuments()) {
            return back()->withErrors([
                'submit' => 'Upload required documents first: '.implode(', ', array_map(fn ($t) => $t->label(), $missing)),
            ]);
        }

        $application->update([
            'status' => OnboardingStatus::Submitted,
            'submitted_at' => now(),
        ]);
        $application->logEvent('submitted', 'Submitted for review', 'user', $request->user()->id);

        return redirect()
            ->route('dashboard.onboarding.show', $application)
            ->with('status', 'Submitted! Our team reviews applications within1 business day.');
    }

    public function resubmit(Request $request, OnboardingApplication $application)
    {
        $this->authorizeOrg($request, $application);

        if ($application->status !== OnboardingStatus::Query) {
            return back()->withErrors(['resubmit' => 'Only applications with an open query can be resubmitted.']);
        }

        $application->update([
            'status' => OnboardingStatus::Submitted,
            'submitted_at' => now(),
        ]);
        $application->logEvent('query_responded', $request->input('response', 'Query response submitted'), 'user', $request->user()->id);

        return redirect()
            ->route('dashboard.onboarding.show', $application)
            ->with('status', 'Response submitted — back in the review queue.');
    }

    public function show(Request $request, OnboardingApplication $application)
    {
        $this->authorizeOrg($request, $application);

        $application->load([
            'directors',
            'documents',
            'events.actor',
            'reviewer',
        ]);

        return view('dashboard.onboarding.show', [
            'application' => $application,
            'steps' => self::STEPS,
        ]);
    }

    public function destroy(Request $request, OnboardingApplication $application)
    {
        $this->authorizeOrg($request, $application);

        if ($application->status !== OnboardingStatus::Draft) {
            return back()->withErrors(['discard' => 'Only draft applications can be discarded.']);
        }

        foreach ($application->documents as $doc) {
            Storage::disk('local')->delete($doc->path);
        }
        $application->logEvent('discarded', null, 'user', $request->user()->id);
        $application->delete();

        return redirect()
            ->route('dashboard.onboarding.index')
            ->with('status', 'Application discarded.');
    }

    public function download(Request $request, OnboardingApplication $application, OnboardingDocument $document)
    {
        $this->authorizeOrg($request, $application);

        abort_unless($document->onboarding_application_id === $application->id, 404);
        abort_unless(Storage::disk('local')->exists($document->path), 404);

        return Storage::disk('local')->download($document->path, $document->original_name);
    }

    // ── Step handlers ────────────────────────────────────────────────────────

    private function saveDirectors(Request $request, OnboardingApplication $application): void
    {
        $data = $request->validate([
            'directors' => ['required', 'array', 'min:1', 'max:20'],
            'directors.*.name' => ['required', 'string', 'max:160'],
            'directors.*.pan' => ['required', 'string', 'size:10', 'regex:/^[A-Z]{5}[0-9]{4}[A-Z]$/'],
            'directors.*.dob' => ['required', 'date', 'before_or_equal:today', 'after:1900-01-01'],
            'directors.*.designation' => ['required', 'string', 'max:60'],
            'directors.*.shareholding_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $total = array_sum(array_map(
            fn ($d) => (float) ($d['shareholding_percent'] ?? 0),
            $data['directors'],
        ));
        if ($total > 100.001) {
            abort(back()->withErrors(['directors' => 'Total shareholding cannot exceed100%.']));
        }

        $application->directors()->delete();
        foreach ($data['directors'] as $row) {
            $application->directors()->create($row);
        }
    }

    private function saveDocuments(Request $request, OnboardingApplication $application): void
    {
        $valid = ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'];

        $request->validate([
            'documents' => ['required', 'array'],
            'documents.pan_card' => $valid,
            'documents.address_proof' => $valid,
            'documents.bank_statement' => $valid,
            'documents.photo' => $valid,
        ]);

        $types = $application->client_type === 'proprietorship'
            ? ['pan_card', 'address_proof', 'bank_statement', 'photo']
            : ['pan_card', 'incorporation_certificate', 'address_proof', 'bank_statement', 'photo'];

        if (in_array($application->client_type, ['company', 'llp', 'partnership'], true)) {
            $request->validate(['documents.incorporation_certificate' => $valid]);
        }

        foreach ($types as $type) {
            $file = $request->file('documents.'.$type);
            if (! $file || ! $file->isValid()) {
                continue;
            }

            // Replace a previous upload of the same type.
            $existing = $application->documents()->where('doc_type', $type)->first();
            if ($existing) {
                Storage::disk('local')->delete($existing->path);
                $existing->delete();
            }

            $dir = 'onboarding/'.$application->public_id;
            $path = $file->storeAs($dir, $type.'_'.$file->getClientOriginalName(), 'local');

            $application->documents()->create([
                'doc_type' => $type,
                'original_name' => $file->getClientOriginalName(),
                'path' => $path,
                'mime' => $file->getMimeType(),
                'size' => $file->getSize(),
                'verification_status' => 'pending',
            ]);
        }
    }

    private function saveConsent(Request $request, OnboardingApplication $application): void
    {
        $data = $request->validate([
            'consent_verify' => ['accepted'],
            'consent_declaration' => ['accepted'],
            'consent_authority' => ['accepted'],
            'consent_name' => ['required', 'string', 'max:160'],
        ]);

        $application->update([
            'consent_name' => $data['consent_name'],
            'consent_at' => now(),
        ]);
    }

    private function authorizeOrg(Request $request, OnboardingApplication $application): void
    {
        abort_unless($application->organisation_id === $request->user()->organisation_id, 404);
    }
}

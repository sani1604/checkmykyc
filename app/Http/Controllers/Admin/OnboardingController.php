<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OnboardingStatus;
use App\Http\Controllers\Controller;
use App\Models\OnboardingApplication;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Review queue for client KYC onboarding applications (PRD operations).
 */
class OnboardingController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status');
        $query = OnboardingApplication::with(['organisation', 'directors', 'documents'])
            ->withCount('directors', 'documents')
            ->latest('id');

        if ($status && OnboardingStatus::tryFrom($status)) {
            $query->where('status', $status);
        }

        $applications = $query->paginate(15)->withQueryString();
        $counts = OnboardingApplication::selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');

        return view('admin.onboarding.index', compact('applications', 'counts', 'status'));
    }

    public function show(OnboardingApplication $application)
    {
        $application->load([
            'organisation',
            'creator',
            'reviewer',
            'directors',
            'documents',
            'events.actor',
        ]);

        return view('admin.onboarding.show', compact('application'));
    }

    public function download(Request $request, OnboardingApplication $application, \App\Models\OnboardingDocument $document)
    {
        abort_unless($document->onboarding_application_id === $application->id, 404);
        abort_unless(\Illuminate\Support\Facades\Storage::disk('local')->exists($document->path), 404);

        return \Illuminate\Support\Facades\Storage::disk('local')->download($document->path, $document->original_name);
    }

    public function updateStatus(Request $request, OnboardingApplication $application)
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['start_review', 'query', 'verify', 'reject'])],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'action.in' => 'Unknown review action.',
            'notes.required' => 'Notes are required for queries and rejections.',
        ]);

        $action = $data['action'];
        $notes = $data['notes'] ?? null;
        $from = $application->status;

        $valid = match ($action) {
            'start_review' => $from === OnboardingStatus::Submitted,
            'query', 'reject' => in_array($from, [OnboardingStatus::Submitted, OnboardingStatus::InReview], true) && filled($notes),
            'verify' => $from === OnboardingStatus::InReview,
            default => false,
        };

        if (! $valid) {
            return back()->withErrors(['action' => 'This action is not allowed from the current status ('.$from->value.').'
                .($notes === null && in_array($action, ['query', 'reject'], true)
                    ? ' Notes are required.' : '')]);
        }

        $application->update(match ($action) {
            'start_review' => ['status' => OnboardingStatus::InReview],
            'query' => ['status' => OnboardingStatus::Query, 'review_notes' => $notes, 'reviewed_by' => $request->user()->id, 'reviewed_at' => now()],
            'verify' => ['status' => OnboardingStatus::Verified, 'review_notes' => $notes, 'reviewed_by' => $request->user()->id, 'reviewed_at' => now()],
            'reject' => ['status' => OnboardingStatus::Rejected, 'review_notes' => $notes, 'reviewed_by' => $request->user()->id, 'reviewed_at' => now()],
        });

        $event = match ($action) {
            'start_review' => 'review_started',
            'query' => 'query_raised',
            'verify' => 'verified',
            'reject' => 'rejected',
        };
        $application->logEvent($event, $notes, 'admin', $request->user()->id);

        AuditLogger::log('onboarding.'.$action, 'onboarding_application', $application->id, ['status' => $from->value], [
            'status' => $application->status->value,
            'notes' => $notes,
        ]);

        return redirect()
            ->route('admin.onboarding.show', $application)
            ->with('status', 'Application marked as "'.$application->status->label().'".');
    }
}

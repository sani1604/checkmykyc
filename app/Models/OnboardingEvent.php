<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OnboardingEvent extends Model
{
    protected $fillable = [
        'onboarding_application_id', 'event', 'notes', 'actor_type', 'actor_id',
    ];

    public function application(): BelongsTo
    {
        return $this->belongsTo(OnboardingApplication::class, 'onboarding_application_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function label(): string
    {
        return match ($this->event) {
            'created' => 'Application created',
            'step_completed' => 'Step completed',
            'submitted' => 'Submitted for review',
            'review_started' => 'Review started by our team',
            'query_raised' => 'Query raised — action needed',
            'query_responded' => 'Query response submitted',
            'verified' => 'KYC verified ✅',
            'rejected' => 'Application rejected',
            'discarded' => 'Application discarded',
            default => str_replace('_', ' ', ucfirst($this->event)),
        };
    }
}

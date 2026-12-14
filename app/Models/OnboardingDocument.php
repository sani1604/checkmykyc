<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OnboardingDocument extends Model
{
    protected $fillable = [
        'onboarding_application_id', 'onboarding_director_id',
        'doc_type', 'original_name', 'path', 'mime', 'size',
        'verification_status', 'notes',
    ];

    protected $casts = [
        'size' => 'integer',
    ];

    public function application(): BelongsTo
    {
        return $this->belongsTo(OnboardingApplication::class, 'onboarding_application_id');
    }

    public function typeLabel(): string
    {
        return \App\Enums\OnboardingDocType::tryFrom($this->doc_type)?->label() ?? $this->doc_type;
    }
}

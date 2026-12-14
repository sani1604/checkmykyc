<?php

namespace App\Models;

use App\Enums\OnboardingStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OnboardingApplication extends Model
{
    protected $fillable = [
        'public_id', 'organisation_id', 'created_by',
        'client_name', 'client_type', 'client_pan', 'gstin', 'incorporation_no', 'industry',
        'email', 'mobile', 'address_line', 'city', 'state', 'pincode',
        'status', 'current_step',
        'consent_name', 'consent_at', 'submitted_at',
        'reviewed_by', 'reviewed_at', 'review_notes',
    ];

    protected $casts = [
        'status' => OnboardingStatus::class,
        'current_step' => 'integer',
        'consent_at' => 'datetime',
        'submitted_at' => 'datetime',
        'reviewed_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model) {
            if (blank($model->public_id)) {
                $model->public_id = 'onb_'.bin2hex(random_bytes(12));
            }
        });
    }

    public function organisation(): BelongsTo
    {
        return $this->belongsTo(Organisation::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function directors(): HasMany
    {
        return $this->hasMany(OnboardingDirector::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(OnboardingDocument::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(OnboardingEvent::class)->latest('id');
    }

    public function logEvent(string $event, ?string $notes = null, string $actorType = 'user', ?int $actorId = null): void
    {
        $this->events()->create([
            'event' => $event,
            'notes' => $notes,
            'actor_type' => $actorType,
            'actor_id' => $actorId,
        ]);
    }

    public function isEditable(): bool
    {
        return in_array($this->status, [OnboardingStatus::Draft, OnboardingStatus::Query], true);
    }

    public function isFullyPrepared(): bool
    {
        return $this->current_step >= 5;
    }

    public function requiredDocuments(): array
    {
        return array_values(array_filter(
            \App\Enums\OnboardingDocType::cases(),
            fn ($t) => $t->isRequiredFor($this->client_type),
        ));
    }

    public function missingRequiredDocuments(): array
    {
        $uploaded = $this->documents->pluck('doc_type')->all();

        return array_values(array_filter(
            $this->requiredDocuments(),
            fn ($t) => ! in_array($t->value, $uploaded, true),
        ));
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OnboardingDirector extends Model
{
    protected $fillable = [
        'onboarding_application_id', 'name', 'pan', 'dob',
        'nationality', 'designation', 'shareholding_percent',
    ];

    protected $casts = [
        'dob' => 'date',
        'shareholding_percent' => 'float',
    ];

    public function application(): BelongsTo
    {
        return $this->belongsTo(OnboardingApplication::class, 'onboarding_application_id');
    }
}

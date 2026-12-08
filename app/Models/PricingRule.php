<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PricingRule extends Model
{
    protected $fillable = [
        'scope', 'scope_id', 'api_service_id', 'mode', 'value',
        'priority', 'valid_from', 'valid_to', 'status',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'decimal:4',
            'priority' => 'integer',
            'valid_from' => 'datetime',
            'valid_to' => 'datetime',
        ];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(ApiService::class, 'api_service_id');
    }
}

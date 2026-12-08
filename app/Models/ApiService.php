<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ApiService extends Model
{
    protected $fillable = [
        'name', 'slug', 'category_id', 'endpoint', 'method',
        'request_schema', 'response_schema', 'validation_rules',
        'status', 'base_price', 'version', 'documentation',
        'is_billable_on_failure', 'idempotency_required',
    ];

    protected function casts(): array
    {
        return [
            'request_schema' => 'array',
            'response_schema' => 'array',
            'validation_rules' => 'array',
            'base_price' => 'decimal:4',
            'is_billable_on_failure' => 'boolean',
            'idempotency_required' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ApiCategory::class, 'category_id');
    }

    public function mappings(): HasMany
    {
        return $this->hasMany(ProviderApiMapping::class);
    }

    public function scopeEnabled(Builder $query): Builder
    {
        return $query->where('status', 'enabled');
    }
}

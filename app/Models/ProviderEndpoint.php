<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProviderEndpoint extends Model
{
    protected $fillable = [
        'provider_id', 'api_service_id', 'endpoint_path', 'method',
        'request_mapping', 'response_mapping', 'auth_overrides',
        'timeout_ms', 'retry_config', 'cost_per_call',
        'status', 'priority', 'failover_eligible',
    ];

    protected function casts(): array
    {
        return [
            'request_mapping' => 'array',
            'response_mapping' => 'array',
            'auth_overrides' => 'array',
            'retry_config' => 'array',
            'cost_per_call' => 'decimal:4',
            'failover_eligible' => 'boolean',
        ];
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(ApiService::class, 'api_service_id');
    }
}

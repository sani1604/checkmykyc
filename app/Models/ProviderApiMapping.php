<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProviderApiMapping extends Model
{
    protected $fillable = [
        'api_service_id', 'provider_id', 'provider_endpoint_id',
        'status', 'priority', 'weight', 'cost_per_call', 'routing_mode',
    ];

    protected function casts(): array
    {
        return [
            'cost_per_call' => 'decimal:4',
            'priority' => 'integer',
            'weight' => 'integer',
        ];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(ApiService::class, 'api_service_id');
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }

    public function endpoint(): BelongsTo
    {
        return $this->belongsTo(ProviderEndpoint::class, 'provider_endpoint_id');
    }
}

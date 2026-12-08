<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoutingConfig extends Model
{
    protected $fillable = [
        'api_service_id', 'mode', 'primary_mapping_id', 'manual_mapping_id',
        'auto_failover', 'max_retries', 'version', 'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'auto_failover' => 'boolean',
            'max_retries' => 'integer',
            'version' => 'integer',
        ];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(ApiService::class, 'api_service_id');
    }
}

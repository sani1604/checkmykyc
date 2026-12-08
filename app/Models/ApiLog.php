<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApiLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'request_id', 'organisation_id', 'api_service_id', 'provider_id',
        'status', 'http_status', 'latency_ms',
        'request_body', 'response_body', 'error_code', 'ip', 'created_at',
    ];

    protected function casts(): array
    {
        return [
            'request_body' => 'array',
            'response_body' => 'array',
            'created_at' => 'datetime',
        ];
    }
}

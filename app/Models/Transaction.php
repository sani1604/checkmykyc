<?php

namespace App\Models;

use App\Enums\TransactionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Transaction extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'public_request_id', 'organisation_id', 'api_key_id', 'api_service_id',
        'provider_id', 'mapping_id', 'status', 'billable',
        'provider_cost', 'customer_price', 'tax_amount', 'margin',
        'pricing_snapshot', 'wallet_debit_id', 'refund_status',
        'idempotency_key', 'latency_ms', 'provider_latency_ms',
        'failover_count', 'attempts', 'response_snapshot',
        'response_http_status', 'created_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => TransactionStatus::class,
            'billable' => 'boolean',
            'provider_cost' => 'decimal:4',
            'customer_price' => 'decimal:4',
            'tax_amount' => 'decimal:4',
            'margin' => 'decimal:4',
            'pricing_snapshot' => 'array',
            'attempts' => 'array',
            'response_snapshot' => 'array',
            'response_http_status' => 'integer',
            'failover_count' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $transaction) {
            if (empty($transaction->public_request_id)) {
                $transaction->public_request_id = 'as_req_'.Str::uuid()->toString();
            }
        });
    }

    public function organisation(): BelongsTo
    {
        return $this->belongsTo(Organisation::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(ApiService::class, 'api_service_id');
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }

    public function apiKey(): BelongsTo
    {
        return $this->belongsTo(ApiKey::class);
    }
}

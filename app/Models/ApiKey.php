<?php

namespace App\Models;

use App\Enums\ApiKeyType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ApiKey extends Model
{
    protected $fillable = [
        'organisation_id', 'name', 'key_prefix', 'key_hash', 'type',
        'permissions', 'ip_whitelist', 'expires_at', 'last_used_at', 'revoked_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => ApiKeyType::class,
            'permissions' => 'array',
            'ip_whitelist' => 'array',
            'expires_at' => 'datetime',
            'last_used_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function organisation(): BelongsTo
    {
        return $this->belongsTo(Organisation::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }

    public function isUsable(): bool
    {
        if ($this->isRevoked()) {
            return false;
        }

        if ($this->expires_at !== null && $this->expires_at->isPast()) {
            return false;
        }

        return true;
    }

    public function allowsService(int $apiServiceId): bool
    {
        if ($this->permissions === null || $this->permissions === []) {
            return true;
        }

        return in_array($apiServiceId, $this->permissions, true);
    }
}

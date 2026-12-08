<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Organisation extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name', 'contact_name', 'email', 'mobile', 'gstin', 'business_type',
        'website', 'address', 'verification_status', 'status',
        'allowed_categories', 'rate_limit_per_min', 'ip_whitelist',
        'low_balance_threshold', 'min_balance',
    ];

    protected function casts(): array
    {
        return [
            'allowed_categories' => 'array',
            'ip_whitelist' => 'array',
            'rate_limit_per_min' => 'integer',
            'low_balance_threshold' => 'decimal:2',
            'min_balance' => 'decimal:2',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function wallet(): HasOne
    {
        return $this->hasOne(Wallet::class);
    }

    public function apiKeys(): HasMany
    {
        return $this->hasMany(ApiKey::class);
    }

    public function webhooks(): HasMany
    {
        return $this->hasMany(Webhook::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isVerified(): bool
    {
        return $this->verification_status === 'verified';
    }
}

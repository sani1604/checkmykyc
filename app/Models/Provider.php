<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Provider extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name', 'code', 'website', 'description', 'auth_type', 'base_url',
        'environment', 'credentials', 'status', 'priority', 'health_status',
        'timeout_ms', 'rate_limit_per_min', 'last_health_check_at',
    ];

    protected $hidden = [
        'credentials',
    ];

    protected function casts(): array
    {
        return [
            'credentials' => 'encrypted',
            'priority' => 'integer',
            'timeout_ms' => 'integer',
            'rate_limit_per_min' => 'integer',
            'last_health_check_at' => 'datetime',
        ];
    }

    public function endpoints(): HasMany
    {
        return $this->hasMany(ProviderEndpoint::class);
    }

    public function mappings(): HasMany
    {
        return $this->hasMany(ProviderApiMapping::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isHealthy(): bool
    {
        return in_array($this->health_status, ['healthy', 'unknown'], true);
    }
}

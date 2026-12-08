<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id', 'role', 'action', 'entity', 'entity_id',
        'old_values', 'new_values', 'ip', 'user_agent', 'created_at',
    ];

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Record an audited action. Used for credential views, price changes,
     * provider toggles, refunds and wallet adjustments (PRD §2).
     */
    public static function record(
        string $action,
        ?string $entity = null,
        ?int $entityId = null,
        ?array $old = null,
        ?array $new = null,
    ): self {
        $user = Auth::user();

        return self::create([
            'user_id' => $user?->id,
            'role' => $user?->getRoleNames()->first() ?? $user?->role,
            'action' => $action,
            'entity' => $entity,
            'entity_id' => $entityId,
            'old_values' => $old,
            'new_values' => $new,
            'ip' => Request::ip(),
            'user_agent' => Request::userAgent(),
            'created_at' => now(),
        ]);
    }
}

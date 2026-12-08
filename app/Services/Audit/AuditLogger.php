<?php

namespace App\Services\Audit;

use App\Models\AuditLog;

class AuditLogger
{
    public static function log(
        string $action,
        ?string $entity = null,
        ?int $entityId = null,
        ?array $old = null,
        ?array $new = null,
    ): AuditLog {
        return AuditLog::record($action, $entity, $entityId, $old, $new);
    }
}

<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;

class AuditLogger
{
    public static function log(?User $user, string $action, ?string $entityType = null, ?int $entityId = null, array $details = []): void
    {
        AuditLog::create([
            'user_id' => $user?->user_id,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'details' => $details ?: null,
        ]);
    }
}

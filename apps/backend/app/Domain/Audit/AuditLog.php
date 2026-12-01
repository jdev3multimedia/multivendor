<?php

namespace App\Domain\Audit;

use App\Domain\Audit\Models\AuditEvent;
use Illuminate\Http\Request;

class AuditLog
{
    public static function record(?Request $request, string $action, ?string $entityType = null, ?int $entityId = null, ?int $tenantId = null, ?int $actorId = null): void
    {
        AuditEvent::query()->create([
            'tenant_id' => $tenantId,
            'actor_user_id' => $actorId ?? $request?->user()?->id,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'ip' => $request?->ip(),
        ]);
    }
}

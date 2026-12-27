<?php

namespace App\Modules\AdministrationAudit\Listeners;

use App\Modules\AdministrationAudit\Events\AdminActionOccurred;
use App\Modules\AdministrationAudit\Models\AuditLog;

class RecordAdminAuditLog
{
    public function handle(AdminActionOccurred $event): void
    {
        AuditLog::query()->create([
            'event_uuid' => $event->eventUuid,
            'actor_id' => $event->actorId,
            'action' => $event->action,
            'target_type' => $event->targetType,
            'target_id' => $event->targetId,
            'metadata' => $event->metadata,
            'ip_address' => $event->ipAddress,
        ]);
    }
}

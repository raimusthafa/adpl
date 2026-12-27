<?php

namespace App\Modules\AdministrationAudit\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

/**
 * Internal domain event triggered on sensitive administrative actions (Auditability, Priority 3).
 */
class AdminActionOccurred
{
    use Dispatchable, SerializesModels;

    public readonly string $eventUuid;

    /**
     * @param  array<string, mixed>  $metadata
     */
    public function __construct(
        public readonly int $actorId,
        public readonly string $action,
        public readonly string $targetType,
        public readonly int $targetId,
        public readonly array $metadata = [],
        public readonly ?string $ipAddress = null,
        ?string $eventUuid = null,
    ) {
        $this->eventUuid = $eventUuid ?? (string) Str::uuid();
    }
}

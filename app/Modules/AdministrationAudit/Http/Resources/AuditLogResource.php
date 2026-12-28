<?php

namespace App\Modules\AdministrationAudit\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Typed API Resource for AuditLog entries (OpenAPI 3.1.0 schema clarity for Scramble).
 *
 * @property int $id
 * @property string $event_uuid
 * @property int $actor_id
 * @property string $action
 * @property string $target_type
 * @property int $target_id
 * @property array<string, mixed>|null $metadata
 * @property string|null $ip_address
 */
class AuditLogResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'event_uuid' => (string) $this->event_uuid,
            'actor_id' => (int) $this->actor_id,
            'action' => (string) $this->action,
            'target_type' => (string) $this->target_type,
            'target_id' => (int) $this->target_id,
            'metadata' => $this->metadata,
            'ip_address' => $this->ip_address,
            'actor' => $this->whenLoaded('actor', fn () => [
                'id' => (int) $this->actor->id,
                'name' => (string) $this->actor->name,
                'email' => (string) $this->actor->email,
                'role' => (string) $this->actor->role,
            ]),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}

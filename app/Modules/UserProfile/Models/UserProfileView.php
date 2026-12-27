<?php

namespace App\Modules\UserProfile\Models;

/**
 * Lightweight read model representing public user profile data (FR-004, FR-005, FR-014).
 */
class UserProfileView
{
    public function __construct(
        public readonly int $id,
        public readonly ?string $nim,
        public readonly string $name,
        public readonly string $reputationBadge,
    ) {
    }

    /**
     * @return array{id: int, nim: string|null, name: string, reputation_badge: string}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'nim' => $this->nim,
            'name' => $this->name,
            'reputation_badge' => $this->reputationBadge,
        ];
    }
}

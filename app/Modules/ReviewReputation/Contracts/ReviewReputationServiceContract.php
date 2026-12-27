<?php

namespace App\Modules\ReviewReputation\Contracts;

interface ReviewReputationServiceContract
{
    /**
     * Stub contract to retrieve reputation summary for a user.
     *
     * @return array{average_rating: float, review_count: int}
     */
    public function getUserReputation(int $userId): array;
}

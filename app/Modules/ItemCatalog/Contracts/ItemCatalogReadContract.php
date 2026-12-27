<?php

namespace App\Modules\ItemCatalog\Contracts;

/**
 * Read-only contract exposed to the Search module (ASR-04 / Modular Monolith encapsulation).
 * Search reads catalog data through this interface without directly mutating ItemCatalog tables.
 *
 * Returns JSON-serializable paginated arrays so caching works safely with
 * Laravel's serializable_classes=false protection across Redis, file, database, and array stores.
 */
interface ItemCatalogReadContract
{
    /**
     * @return array<string, mixed>
     */
    public function paginateCatalog(?string $category = null, int $page = 1, int $perPage = 12): array;

    /**
     * @return array<string, mixed>
     */
    public function searchAvailableItems(?string $keyword, ?string $category = null, int $page = 1, int $perPage = 12): array;
}

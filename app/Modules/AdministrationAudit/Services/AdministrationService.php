<?php

namespace App\Modules\AdministrationAudit\Services;

use App\Modules\AdministrationAudit\Events\AdminActionOccurred;
use App\Modules\AdministrationAudit\Models\AuditLog;
use App\Modules\IdentityAccess\Models\User;
use App\Modules\ItemCatalog\Models\Item;
use App\Modules\ItemCatalog\Services\ItemCatalogService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * Administration & Audit module service (FR-017..FR-021).
 *
 * Calls ItemCatalogService through its public API and records administrative actions
 * via the internal AdminActionOccurred event (decoupled audit trail).
 */
class AdministrationService
{
    public function __construct(
        private readonly ItemCatalogService $catalogService,
    ) {
    }

    /**
     * @return array{total_users: int, total_items: int, total_audit_logs: int}
     */
    public function getDashboardSummary(): array
    {
        return [
            'total_users' => User::query()->count(),
            'total_items' => Item::query()->count(),
            'total_audit_logs' => AuditLog::query()->count(),
        ];
    }

    public function moderateDeleteItem(User $admin, Item $item, ?string $reason = null, ?string $ipAddress = null): void
    {
        $snapshot = [
            'name' => $item->name,
            'category' => $item->category,
            'seller_id' => $item->user_id,
            'reason' => $reason ?? 'Moderasi administrator',
        ];
        $itemId = $item->id;

        DB::transaction(function () use ($admin, $item, $itemId, $snapshot, $ipAddress): void {
            $this->catalogService->deleteItem($item);

            event(new AdminActionOccurred(
                actorId: $admin->id,
                action: 'item.deleted_by_admin',
                targetType: 'items',
                targetId: $itemId,
                metadata: $snapshot,
                ipAddress: $ipAddress,
            ));
        });
    }

    public function listAuditLogs(int $perPage = 20): LengthAwarePaginator
    {
        return AuditLog::query()
            ->with('actor:id,name,email,role')
            ->latest('id')
            ->paginate($perPage);
    }
}

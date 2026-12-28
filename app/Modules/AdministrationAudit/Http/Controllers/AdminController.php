<?php

namespace App\Modules\AdministrationAudit\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\AdministrationAudit\Http\Resources\AuditLogResource;
use App\Modules\AdministrationAudit\Services\AdministrationService;
use App\Modules\ItemCatalog\Models\Item;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AdminController extends Controller
{
    public function __construct(
        private readonly AdministrationService $adminService,
    ) {
    }

    /**
     * Ringkasan Dashboard Administrator
     */
    public function dashboard(): JsonResponse
    {
        return response()->json([
            'data' => $this->adminService->getDashboardSummary(),
        ]);
    }

    /**
     * Hapus Barang oleh Administrator (Tercatat di Audit Trail)
     */
    public function deleteItem(Request $request, Item $item): JsonResponse
    {
        $reason = $request->input('reason');

        $this->adminService->moderateDeleteItem(
            admin: $request->user(),
            item: $item,
            reason: is_string($reason) ? $reason : null,
            ipAddress: $request->ip(),
        );

        return response()->json([
            'message' => 'Barang berhasil dihapus oleh administrator dan dicatat ke audit trail.',
        ]);
    }

    /**
     * Daftar Audit Log Aktivitas Administrator
     */
    public function auditLogs(): AnonymousResourceCollection
    {
        return AuditLogResource::collection($this->adminService->listAuditLogs());
    }
}

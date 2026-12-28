<?php

namespace App\Modules\ItemCatalog\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\ItemCatalog\Http\Requests\StoreItemRequest;
use App\Modules\ItemCatalog\Http\Requests\UpdateItemRequest;
use App\Modules\ItemCatalog\Http\Resources\ItemResource;
use App\Modules\ItemCatalog\Models\Item;
use App\Modules\ItemCatalog\Services\ItemCatalogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ItemCatalogController extends Controller
{
    public function __construct(
        private readonly ItemCatalogService $catalogService,
    ) {
    }

    /**
     * Daftar Katalog Barang (Cached & Paginated)
     *
     * Mengembalikan daftar barang yang tersedia dengan pagination 12 item per halaman dan caching TTL 60 detik.
     */
    public function index(Request $request): JsonResponse
    {
        $category = $request->query('category');
        $page = max(1, (int) $request->query('page', 1));

        $items = $this->catalogService->paginateCatalog(
            category: is_string($category) && $category !== '' ? $category : null,
            page: $page,
            perPage: 12,
        );

        return response()->json($items);
    }

    /**
     * Detail Barang
     */
    public function show(Item $item): JsonResponse
    {
        $item->load('seller:id,name,nim,reputation_badge');

        return response()->json([
            'data' => new ItemResource($item),
        ]);
    }

    /**
     * Tambah Barang Baru
     */
    public function store(StoreItemRequest $request): JsonResponse
    {
        $item = $this->catalogService->createItem(
            userId: (int) $request->user()->id,
            data: $request->validated(),
        );

        return response()->json([
            'message' => 'Barang berhasil ditambahkan.',
            'data' => new ItemResource($item),
        ], 201);
    }

    /**
     * Perbarui Data Barang
     */
    public function update(UpdateItemRequest $request, Item $item): JsonResponse
    {
        $updated = $this->catalogService->updateItem($item, $request->validated());

        return response()->json([
            'message' => 'Barang berhasil diperbarui.',
            'data' => new ItemResource($updated),
        ]);
    }

    /**
     * Hapus Barang
     */
    public function destroy(Request $request, Item $item): JsonResponse
    {
        $user = $request->user();

        if (! $user || (! $user->isAdmin() && $item->user_id !== $user->id)) {
            return response()->json([
                'message' => 'Forbidden. Anda tidak berhak menghapus barang ini.',
            ], 403);
        }

        $this->catalogService->deleteItem($item);

        return response()->json([
            'message' => 'Barang berhasil dihapus.',
        ]);
    }

    /**
     * Toggle Wishlist Barang
     */
    public function toggleWishlist(Request $request, Item $item): JsonResponse
    {
        $result = $this->catalogService->toggleWishlist(
            userId: (int) $request->user()->id,
            itemId: $item->id,
        );

        return response()->json([
            'message' => $result['wishlisted']
                ? 'Barang ditambahkan ke wishlist.'
                : 'Barang dihapus dari wishlist.',
            'data' => $result,
        ]);
    }
}

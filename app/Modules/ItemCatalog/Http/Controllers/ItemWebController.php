<?php

namespace App\Modules\ItemCatalog\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\ItemCatalog\Models\Item;
use App\Modules\ItemCatalog\Services\ItemCatalogService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class ItemWebController extends Controller
{
    public function __construct(
        private readonly ItemCatalogService $catalogService,
    ) {
    }

    public function index(Request $request): View
    {
        $category = $request->query('category');
        $keyword = trim((string) $request->query('q', ''));
        $page = max(1, (int) $request->query('page', 1));

        $payload = $keyword !== ''
            ? $this->catalogService->searchAvailableItems($keyword, $category ?: null, $page, 12)
            : $this->catalogService->paginateCatalog($category ?: null, $page, 12);

        $items = new LengthAwarePaginator(
            items: collect($payload['data'] ?? [])->map(fn (array $row) => (object) $row),
            total: (int) ($payload['total'] ?? 0),
            perPage: (int) ($payload['per_page'] ?? 12),
            currentPage: (int) ($payload['current_page'] ?? $page),
            options: [
                'path' => $request->url(),
                'query' => $request->query(),
            ],
        );

        $categories = Item::query()
            ->select('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        return view('catalog.index', [
            'items' => $items,
            'categories' => $categories,
            'selectedCategory' => $category,
            'keyword' => $keyword,
        ]);
    }
}

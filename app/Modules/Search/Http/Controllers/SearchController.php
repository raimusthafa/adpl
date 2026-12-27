<?php

namespace App\Modules\Search\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Search\Services\SearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function __construct(
        private readonly SearchService $searchService,
    ) {
    }

    /**
     * Pencarian Barang (Cached & Paginated)
     *
     * Mencari barang berdasarkan kata kunci (`q`) dan opsional kategori (`category`), memanfaatkan database index dan cache TTL 60 detik.
     */
    public function index(Request $request): JsonResponse
    {
        $keyword = $request->query('q');
        $category = $request->query('category');
        $page = max(1, (int) $request->query('page', 1));

        $results = $this->searchService->search(
            keyword: is_string($keyword) && trim($keyword) !== '' ? trim($keyword) : null,
            category: is_string($category) && trim($category) !== '' ? trim($category) : null,
            page: $page,
            perPage: 12,
        );

        return response()->json($results);
    }
}

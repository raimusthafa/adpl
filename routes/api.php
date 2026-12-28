<?php

use App\Modules\AdministrationAudit\Http\Controllers\AdminController;
use App\Modules\IdentityAccess\Http\Controllers\AuthController;
use App\Modules\ItemCatalog\Http\Controllers\ItemCatalogController;
use App\Modules\Search\Http\Controllers\SearchController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| TelU-Marketplace PoC API Routes (Auto-documented by Dedoc Scramble at /docs/api)
|--------------------------------------------------------------------------
*/

// Identity & Access (autentikasi dengan rate limit)
Route::prefix('auth')->group(function (): void {
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::post('/sso', [AuthController::class, 'loginSso'])->middleware('throttle:login');
    Route::post('/logout', [AuthController::class, 'logout'])->middleware('role:civitas,admin');
});

// Item Catalog & Search (publik, di-cache & pagination)
Route::get('/catalog', [ItemCatalogController::class, 'index']);
Route::get('/catalog/{item}', [ItemCatalogController::class, 'show']);
Route::get('/search', [SearchController::class, 'index']);

// Item Catalog (khusus civitas/admin yang login)
Route::middleware('role:civitas,admin')->group(function (): void {
    Route::post('/items', [ItemCatalogController::class, 'store']);
    Route::put('/items/{item}', [ItemCatalogController::class, 'update']);
    Route::delete('/items/{item}', [ItemCatalogController::class, 'destroy']);
    Route::post('/items/{item}/wishlist', [ItemCatalogController::class, 'toggleWishlist']);
});

// Admini & Audit (khusus role admin)
Route::prefix('admin')->middleware('role:admin')->group(function (): void {
    Route::get('/dashboard', [AdminController::class, 'dashboard']);
    Route::delete('/items/{item}', [AdminController::class, 'deleteItem']);
    Route::get('/audit-logs', [AdminController::class, 'auditLogs']);
});

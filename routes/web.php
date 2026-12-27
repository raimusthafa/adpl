<?php

use App\Modules\ItemCatalog\Http\Controllers\ItemWebController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/catalog');
});

Route::get('/catalog', [ItemWebController::class, 'index'])->name('catalog.index');

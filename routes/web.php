<?php

use App\Modules\Catalog\Http\Controllers\Storefront\CatalogController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

// Katalog publik dapat diakses guest (AC-2.7); hanya produk aktif yang disajikan.
Route::get('catalog', [CatalogController::class, 'index'])->name('catalog.index');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';
require __DIR__.'/order.php';
require __DIR__.'/cart.php';

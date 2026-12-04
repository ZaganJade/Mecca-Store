<?php

use App\Modules\Catalog\Http\Controllers\Admin\CategoryController;
use App\Modules\Catalog\Http\Controllers\Admin\ProductController;
use App\Modules\Catalog\Http\Controllers\Admin\ProductMediaController;
use App\Modules\Catalog\Http\Controllers\Admin\ProductVariantController;
use App\Modules\Catalog\Http\Controllers\Storefront\CatalogController;
use App\Modules\Catalog\Http\Controllers\Storefront\ProductPageController;
use App\Modules\Checkout\Http\Controllers\Storefront\CodEligibilityController;
use App\Modules\Inventory\Http\Controllers\Admin\StockBalanceController;
use App\Modules\Inventory\Http\Controllers\Admin\StockMovementController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

// Katalog publik dapat diakses guest (AC-2.7); hanya produk aktif yang disajikan.
Route::get('catalog', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('products/{product:slug}', [ProductPageController::class, 'show'])->name('products.show');

Route::get('checkout/cod', [CodEligibilityController::class, 'show'])->name('checkout.cod');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');

    // TODO(1.3): tambahkan Gate/Policy permission katalog (AD-5).
    Route::middleware('can:access-admin')->prefix('admin')->name('admin.')->group(function () {
        Route::resource('categories', CategoryController::class)->except(['show', 'destroy']);
        Route::patch('categories/{category}/deactivate', [CategoryController::class, 'deactivate'])
            ->name('categories.deactivate');

        Route::resource('products', ProductController::class)->except(['show', 'destroy']);
        Route::patch('products/{product}/deactivate', [ProductController::class, 'deactivate'])
            ->name('products.deactivate');

        Route::get('products/{product}/manage', [ProductVariantController::class, 'index'])
            ->name('products.manage');
        Route::post('products/{product}/variants', [ProductVariantController::class, 'store'])
            ->name('variants.store');
        Route::put('products/{product}/variants/{variant}', [ProductVariantController::class, 'update'])
            ->name('variants.update');
        Route::patch('products/{product}/variants/{variant}/deactivate', [ProductVariantController::class, 'deactivate'])
            ->name('variants.deactivate');

        Route::post('products/{product}/media', [ProductMediaController::class, 'store'])
            ->name('media.store');
        Route::patch('products/{product}/media/reorder', [ProductMediaController::class, 'reorder'])
            ->name('media.reorder');
        Route::delete('products/{product}/media/{media}', [ProductMediaController::class, 'destroy'])
            ->name('media.destroy');
    });

    Route::prefix('admin')->name('admin.')->middleware('can:access-admin')->group(function () {
        Route::get('inventory', [StockBalanceController::class, 'index'])->name('stock.index');
        Route::get('inventory/movements', [StockMovementController::class, 'index'])->name('stock.movements');
    });
});

Route::middleware(['auth', 'verified', 'can:access-admin'])->group(function () {
    Route::inertia('admin', 'dashboard')->name('admin.dashboard');
});

Route::middleware(['auth'])->group(function () {
    Route::inertia('admin', 'dashboard')->name('admin.dashboard');
});

require __DIR__.'/settings.php';
require __DIR__.'/customer.php';
require __DIR__.'/order.php';
require __DIR__.'/pricing.php';
require __DIR__.'/cart.php';
require __DIR__.'/analytics.php';
require __DIR__.'/administration.php';

<?php

use App\Modules\Catalog\Http\Controllers\Admin\CategoryController;
use App\Modules\Catalog\Http\Controllers\Admin\ProductController;
use App\Modules\Catalog\Http\Controllers\Admin\ProductMediaController;
use App\Modules\Catalog\Http\Controllers\Admin\ProductVariantController;
use App\Modules\Catalog\Http\Controllers\Storefront\CatalogController;
use App\Modules\Catalog\Http\Controllers\Storefront\ProductPageController;
use App\Modules\Checkout\Http\Controllers\Storefront\CodEligibilityController;
use App\Modules\Identity\Contracts\Permission;
use App\Modules\Identity\Infrastructure\IdentityGates;
use App\Modules\Inventory\Http\Controllers\Admin\LowStockController;
use App\Modules\Inventory\Http\Controllers\Admin\StockBalanceController;
use App\Modules\Inventory\Http\Controllers\Admin\StockMovementController;
use App\Modules\Inventory\Http\Controllers\Admin\StockOpnameController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

// Katalog publik dapat diakses guest (AC-2.7); hanya produk aktif yang disajikan.
// Pencarian dibatasi per user/IP (SEC-05, AppServiceProvider::configureRateLimiting).
Route::get('catalog', [CatalogController::class, 'index'])->middleware('throttle:catalog-search')->name('catalog.index');
Route::get('products/{product:slug}', [ProductPageController::class, 'show'])->name('products.show');

Route::get('checkout/cod', [CodEligibilityController::class, 'show'])->name('checkout.cod');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');

    // Katalog: staf dengan permission catalog.manage (AC-15.2).
    Route::middleware(['can:access-admin', 'can:'.Permission::CatalogManage->value])->prefix('admin')->name('admin.')->group(function () {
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

    Route::prefix('admin')->name('admin.')->middleware(['can:access-admin', 'can:'.Permission::InventoryManage->value])->group(function () {
        Route::get('inventory', [StockBalanceController::class, 'index'])->name('stock.index');
        Route::get('inventory/movements', [StockMovementController::class, 'index'])->name('stock.movements');
        Route::get('inventory/low-stock', [LowStockController::class, 'index'])->name('stock.low');
        Route::patch('inventory/{stockBalance}/low-stock-threshold', [LowStockController::class, 'updateThreshold'])->name('stock.low.threshold');

        Route::get('inventory/opnames', [StockOpnameController::class, 'index'])->name('stock.opnames.index');
        Route::get('inventory/opnames/create', [StockOpnameController::class, 'create'])->name('stock.opnames.create');
        Route::post('inventory/opnames', [StockOpnameController::class, 'store'])->name('stock.opnames.store');
        Route::get('inventory/opnames/{opname}', [StockOpnameController::class, 'show'])->name('stock.opnames.show');
        Route::post('inventory/opnames/{opname}/submit', [StockOpnameController::class, 'submit'])->name('stock.opnames.submit');

        // Keputusan opname hanya owner (AKS-03).
        Route::middleware('can:'.IdentityGates::OWNER_ONLY)->group(function () {
            Route::post('inventory/opnames/{opname}/approve', [StockOpnameController::class, 'approve'])->name('stock.opnames.approve');
            Route::post('inventory/opnames/{opname}/reject', [StockOpnameController::class, 'reject'])->name('stock.opnames.reject');
        });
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
require __DIR__.'/checkout.php';
require __DIR__.'/analytics.php';
require __DIR__.'/promotion.php';
require __DIR__.'/identity.php';
require __DIR__.'/administration.php';
require __DIR__.'/payment.php';
require __DIR__.'/return.php';
require __DIR__.'/shipping.php';

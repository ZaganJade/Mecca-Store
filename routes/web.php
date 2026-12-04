<?php

use App\Modules\Catalog\Http\Controllers\Admin\CategoryController;
use App\Modules\Catalog\Http\Controllers\Admin\ProductController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');

    Route::middleware('can:access-admin')->prefix('admin')->name('admin.')->group(function () {
        Route::resource('categories', CategoryController::class)->except(['show', 'destroy']);
        Route::patch('categories/{category}/deactivate', [CategoryController::class, 'deactivate'])
            ->name('categories.deactivate');

        Route::resource('products', ProductController::class)->except(['show', 'destroy']);
        Route::patch('products/{product}/deactivate', [ProductController::class, 'deactivate'])
            ->name('products.deactivate');
    });
});

Route::middleware(['auth', 'verified', 'can:access-admin'])->group(function () {
    Route::inertia('admin', 'dashboard')->name('admin.dashboard');
});

Route::middleware(['auth', 'verified', 'can:access-admin'])->group(function () {
    Route::inertia('admin', 'dashboard')->name('admin.dashboard');
});

require __DIR__.'/settings.php';
require __DIR__.'/customer.php';
require __DIR__.'/order.php';

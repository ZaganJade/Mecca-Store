<?php

use App\Modules\Order\Http\Controllers\Admin\OrderController;
use App\Modules\Order\Http\Controllers\Storefront\CustomerOrderController;
use Illuminate\Support\Facades\Route;

// Konfirmasi dan invoice dapat dibuka pemilik order atau lewat signed URL (order tamu).
Route::get('orders/{order}/confirmation', [CustomerOrderController::class, 'confirmation'])
    ->name('orders.confirmation');
Route::get('orders/{order}/invoice', [CustomerOrderController::class, 'invoice'])
    ->name('orders.invoice');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('orders', [CustomerOrderController::class, 'index'])->name('orders.index');
    Route::get('orders/{order}', [CustomerOrderController::class, 'show'])->name('orders.show');

    // TODO(1.3): batasi ke peran admin/owner (AD-5).
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    });
});

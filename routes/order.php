<?php

use App\Modules\Identity\Contracts\Permission;
use App\Modules\Identity\Infrastructure\IdentityGates;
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
    Route::post('orders/{order}/cancel', [CustomerOrderController::class, 'cancel'])->name('orders.cancel');

    Route::middleware(['can:'.IdentityGates::ACCESS_ADMIN, 'can:'.Permission::OrderManage->value])->prefix('admin')->name('admin.')->group(function () {
        Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show');
        Route::post('orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
        Route::post('orders/{order}/hold', [OrderController::class, 'hold'])->name('orders.hold');
        Route::post('orders/{order}/release', [OrderController::class, 'release'])->name('orders.release');
    });
});

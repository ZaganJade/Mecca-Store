<?php

use App\Modules\Shipping\Http\Controllers\Admin\FulfillmentController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'can:access-admin'])
    ->prefix('admin/fulfillment')
    ->name('admin.fulfillment.')
    ->group(function (): void {
        Route::get('/', [FulfillmentController::class, 'index'])->name('index');
        Route::post('orders/{order}/process', [FulfillmentController::class, 'startProcessing'])->name('process');
        Route::post('orders/{order}/pack', [FulfillmentController::class, 'pack'])->name('pack');
        Route::post('orders/{order}/ship', [FulfillmentController::class, 'ship'])->name('ship');
        Route::post('orders/{order}/deliver', [FulfillmentController::class, 'deliver'])->name('deliver');
        Route::post('orders/{order}/fail-delivery', [FulfillmentController::class, 'failDelivery'])->name('fail-delivery');
        Route::post('orders/{order}/reship', [FulfillmentController::class, 'reship'])->name('reship');
        Route::post('orders/{order}/return-to-sender', [FulfillmentController::class, 'returnToSender'])->name('return-to-sender');
        Route::post('orders/{order}/receive-rts', [FulfillmentController::class, 'receiveReturnedPackage'])->name('receive-rts');
        Route::post('orders/{order}/cancel', [FulfillmentController::class, 'cancel'])->name('cancel');
    });

Route::middleware(['auth', 'verified', 'can:access-admin'])
    ->get('admin/shipping/labels/{awb}', [FulfillmentController::class, 'label'])
    ->name('admin.shipping.labels.show');

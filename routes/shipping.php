<?php

use App\Modules\Identity\Contracts\Permission;
use App\Modules\Shipping\Http\Controllers\Admin\FulfillmentController;
use App\Modules\Shipping\Http\Controllers\Storefront\CustomerTrackingController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'can:access-admin', 'can:'.Permission::FulfillmentManage->value])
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
        Route::post('orders/{order}/awb', [FulfillmentController::class, 'updateAwb'])->name('awb');
        Route::post('orders/{order}/sync-tracking', [FulfillmentController::class, 'syncTracking'])->name('sync-tracking');
    });

Route::middleware(['auth', 'verified', 'can:access-admin', 'can:'.Permission::FulfillmentManage->value])
    ->get('admin/shipping/labels/{awb}', [FulfillmentController::class, 'label'])
    ->name('admin.shipping.labels.show');
Route::get('orders/{order}/tracking', [CustomerTrackingController::class, 'show'])
    ->name('orders.tracking.show');

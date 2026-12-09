<?php

use App\Modules\Identity\Contracts\Permission;
use App\Modules\Payment\Http\Controllers\Admin\CodSettlementController;
use App\Modules\Payment\Http\Controllers\Storefront\PaymentInstructionController;
use Illuminate\Support\Facades\Route;

Route::get('orders/{order}/payment', [PaymentInstructionController::class, 'show'])
    ->name('orders.payment.show');
Route::post('orders/{order}/payment/charge', [PaymentInstructionController::class, 'store'])
    ->name('orders.payment.store');
Route::get('orders/{order}/payment/return', [PaymentInstructionController::class, 'returnFromGateway'])
    ->name('orders.payment.return');

Route::middleware(['auth', 'verified', 'can:access-admin', 'can:'.Permission::PaymentManage->value])
    ->prefix('admin/payments')
    ->name('admin.payments.')
    ->group(function (): void {
        Route::get('cod-settlements', [CodSettlementController::class, 'index'])
            ->name('cod-settlements.index');
        Route::post('cod-settlements/{codSettlement}/collect', [CodSettlementController::class, 'collect'])
            ->name('cod-settlements.collect');
        Route::post('cod-settlements/{codSettlement}/fail', [CodSettlementController::class, 'fail'])
            ->name('cod-settlements.fail');
        Route::post('cod-settlements/{codSettlement}/settle', [CodSettlementController::class, 'settle'])
            ->name('cod-settlements.settle');
        Route::post('cod-settlements/{codSettlement}/reconcile', [CodSettlementController::class, 'reconcile'])
            ->middleware('can:owner-only')
            ->name('cod-settlements.reconcile');
    });

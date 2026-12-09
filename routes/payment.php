<?php

use App\Modules\Payment\Http\Controllers\Admin\CodSettlementController;
use App\Modules\Payment\Http\Controllers\Admin\RefundController;
use App\Modules\Payment\Http\Controllers\Storefront\PaymentInstructionController;
use Illuminate\Support\Facades\Route;

Route::get('orders/{order}/payment', [PaymentInstructionController::class, 'show'])
    ->name('orders.payment.show');
Route::post('orders/{order}/payment/charge', [PaymentInstructionController::class, 'store'])
    ->name('orders.payment.store');
Route::get('orders/{order}/payment/return', [PaymentInstructionController::class, 'returnFromGateway'])
    ->name('orders.payment.return');

Route::middleware(['auth', 'verified', 'can:access-admin'])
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

        Route::get('refunds', [RefundController::class, 'index'])
            ->name('refunds.index');
        Route::post('refunds', [RefundController::class, 'store'])
            ->name('refunds.store');
        Route::post('refunds/approvals/{refundApproval}/decide', [RefundController::class, 'decideApproval'])
            ->middleware('can:owner-only')
            ->name('refunds.approvals.decide');
        Route::post('refunds/{refund}/retry', [RefundController::class, 'retry'])
            ->name('refunds.retry');
        Route::post('refunds/{refund}/complete-manual', [RefundController::class, 'completeManual'])
            ->name('refunds.complete-manual');
        Route::post('refunds/{refund}/fail-manual', [RefundController::class, 'failManual'])
            ->name('refunds.fail-manual');
    });

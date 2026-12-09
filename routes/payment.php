<?php

use App\Modules\Identity\Contracts\Permission;
use App\Modules\Payment\Http\Controllers\Admin\CodSettlementController;
use App\Modules\Payment\Http\Controllers\Admin\PaymentController;
use App\Modules\Payment\Http\Controllers\Admin\RefundController;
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
        // Payment, event, dan rekonsiliasi (AC-6.5, AC-6.8): staf melihat, owner menyelesaikan.
        Route::get('/', [PaymentController::class, 'index'])->name('index');
        Route::post('reconciliation/{reconciliationItem}/mark-paid', [PaymentController::class, 'markPaid'])
            ->middleware('can:owner-only')
            ->name('reconciliation.mark-paid');
        Route::post('reconciliation/{reconciliationItem}/resolve', [PaymentController::class, 'close'])
            ->middleware('can:owner-only')
            ->name('reconciliation.resolve');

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

<?php

use App\Modules\Identity\Contracts\Permission;
use App\Modules\Return\Http\Controllers\Admin\ReturnReviewController;
use App\Modules\Return\Http\Controllers\EvidenceController;
use App\Modules\Return\Http\Controllers\Storefront\ReturnController;
use App\Modules\Return\Http\Controllers\Storefront\ReturnResponseController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::get('returns/evidence/{evidence}', [EvidenceController::class, 'show'])->middleware('signed')->name('returns.evidence');
    Route::middleware('can:shop')->group(function (): void {
        Route::get('returns', [ReturnController::class, 'index'])->name('returns.index');
        Route::get('orders/{orderNumber}/returns/create', [ReturnController::class, 'create'])->name('returns.create');
        Route::post('orders/{orderNumber}/returns', [ReturnController::class, 'store'])->name('returns.store');
        Route::get('returns/{returnCase}', [ReturnController::class, 'show'])->name('returns.show');
        Route::post('returns/{returnCase}/reply', [ReturnResponseController::class, 'reply'])->name('returns.reply');
        Route::post('returns/{returnCase}/ship-back', [ReturnResponseController::class, 'ship'])->name('returns.ship-back');
        Route::post('returns/{returnCase}/cancel', [ReturnResponseController::class, 'cancel'])->name('returns.cancel');
    });
    Route::middleware(['can:access-admin', 'can:'.Permission::OrderManage->value])->prefix('admin/returns')->name('admin.returns.')->group(function (): void {
        Route::get('/', [ReturnReviewController::class, 'index'])->name('index');
        Route::get('{returnCase}', [ReturnReviewController::class, 'show'])->name('show');
        Route::post('{returnCase}/decision', [ReturnReviewController::class, 'decide'])->name('decision');
        Route::post('{returnCase}/receive', [ReturnReviewController::class, 'receive'])->name('receive');
        Route::post('{returnCase}/inspect', [ReturnReviewController::class, 'inspect'])->name('inspect');
        Route::post('{returnCase}/replacement', [ReturnReviewController::class, 'replacement'])->name('replacement');
    });
});

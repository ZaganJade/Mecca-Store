<?php

use App\Modules\Return\Http\Controllers\EvidenceController;
use App\Modules\Return\Http\Controllers\Storefront\ReturnController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::get('returns/evidence/{evidence}', [EvidenceController::class, 'show'])->middleware('signed')->name('returns.evidence');
    Route::middleware('can:shop')->group(function (): void {
        Route::get('returns', [ReturnController::class, 'index'])->name('returns.index');
        Route::get('orders/{orderNumber}/returns/create', [ReturnController::class, 'create'])->name('returns.create');
        Route::post('orders/{orderNumber}/returns', [ReturnController::class, 'store'])->name('returns.store');
        Route::get('returns/{returnCase}', [ReturnController::class, 'show'])->name('returns.show');
    });
});

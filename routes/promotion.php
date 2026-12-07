<?php

use App\Modules\Identity\Infrastructure\IdentityGates;
use App\Modules\Promotion\Http\Controllers\Admin\CampaignController;
use App\Modules\Promotion\Http\Controllers\Admin\VoucherController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'can:publish-campaign'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('campaigns', [CampaignController::class, 'index'])->name('campaigns.index');
    Route::post('campaigns', [CampaignController::class, 'store'])->name('campaigns.store');
});

Route::middleware(['auth', 'verified', 'can:'.IdentityGates::ACCESS_ADMIN])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('vouchers', [VoucherController::class, 'index'])->name('vouchers.index');
        Route::post('vouchers', [VoucherController::class, 'store'])->name('vouchers.store');
        Route::get('vouchers/{voucher}/edit', [VoucherController::class, 'edit'])->name('vouchers.edit');
        Route::put('vouchers/{voucher}', [VoucherController::class, 'update'])->name('vouchers.update');
        Route::patch('vouchers/{voucher}/active', [VoucherController::class, 'updateActive'])->name('vouchers.active');
    });

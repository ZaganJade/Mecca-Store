<?php

use App\Modules\Identity\Infrastructure\IdentityGates;
use App\Modules\Pricing\Http\Controllers\Admin\HppController;
use App\Modules\Pricing\Http\Controllers\Admin\PriceListController;
use App\Modules\Pricing\Http\Controllers\Admin\PricingSimulatorController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'can:'.IdentityGates::OWNER_ONLY])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('hpp', [HppController::class, 'index'])->name('hpp.index');
        Route::get('hpp/{variant}', [HppController::class, 'show'])->name('hpp.show');
        Route::post('hpp/{variant}/versions', [HppController::class, 'store'])->name('hpp.versions.store');

        Route::get('pricing/simulator', [PricingSimulatorController::class, 'index'])->name('pricing.simulator');
        Route::post('pricing/approvals', [PricingSimulatorController::class, 'requestApproval'])->name('pricing.approvals.store');
        Route::post('pricing/approvals/{approval}/approve', [PricingSimulatorController::class, 'approve'])->name('pricing.approvals.approve');
        Route::post('pricing/approvals/{approval}/reject', [PricingSimulatorController::class, 'reject'])->name('pricing.approvals.reject');

        Route::get('pricing/prices', [PriceListController::class, 'index'])->name('pricing.prices.index');
        Route::get('pricing/prices/{variant}', [PriceListController::class, 'show'])->name('pricing.prices.show');
        Route::post('pricing/prices/{variant}', [PriceListController::class, 'store'])->name('pricing.prices.store');
    });

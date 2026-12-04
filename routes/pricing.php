<?php

use App\Modules\Identity\Infrastructure\IdentityGates;
use App\Modules\Pricing\Http\Controllers\Admin\HppController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'can:'.IdentityGates::OWNER_ONLY])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('hpp', [HppController::class, 'index'])->name('hpp.index');
        Route::get('hpp/{variant}', [HppController::class, 'show'])->name('hpp.show');
        Route::post('hpp/{variant}/versions', [HppController::class, 'store'])->name('hpp.versions.store');
    });

<?php

use App\Modules\Administration\Http\Controllers\Admin\ActivityLogController;
use App\Modules\Administration\Http\Controllers\Admin\SettingsController;
use App\Modules\Identity\Infrastructure\IdentityGates;
use Illuminate\Support\Facades\Route;

// Settings dan activity log hanya untuk owner (FR-042, AKS-03).
Route::middleware(['auth', 'verified', 'can:'.IdentityGates::OWNER_ONLY])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('activity-log', [ActivityLogController::class, 'index'])->name('activity-log.index');

        Route::get('settings', [SettingsController::class, 'edit'])->name('settings.index');
        Route::patch('settings', [SettingsController::class, 'update'])->name('settings.update');
    });

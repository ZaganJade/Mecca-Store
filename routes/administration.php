<?php

use App\Modules\Administration\Http\Controllers\Admin\ActivityLogController;
use App\Modules\Administration\Http\Controllers\Admin\QueueJobFailureController;
use App\Modules\Administration\Http\Controllers\Admin\SettingsController;
use App\Modules\Identity\Contracts\IdentityAbilities;
use Illuminate\Support\Facades\Route;

// Pengaturan dan log internal hanya untuk owner (AD-5).
Route::middleware(['auth', 'verified', 'can:'.IdentityAbilities::OWNER_ONLY])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('activity-log', [ActivityLogController::class, 'index'])->name('activity-log.index');
        Route::get('job-failures', [QueueJobFailureController::class, 'index'])->name('job-failures.index');

        Route::get('settings', [SettingsController::class, 'edit'])->name('settings.index');
        Route::patch('settings', [SettingsController::class, 'update'])->name('settings.update');
    });

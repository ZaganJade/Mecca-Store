<?php

use App\Modules\Administration\Http\Controllers\Admin\ActivityLogController;
use App\Modules\Administration\Http\Controllers\Admin\ContentPageController as AdminContentPageController;
use App\Modules\Administration\Http\Controllers\Admin\IntegrationController;
use App\Modules\Administration\Http\Controllers\Admin\QueueJobFailureController;
use App\Modules\Administration\Http\Controllers\Admin\SettingsController;
use App\Modules\Administration\Http\Controllers\ContentPageController;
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

        Route::get('content', [AdminContentPageController::class, 'index'])->name('content.index');
        Route::post('content', [AdminContentPageController::class, 'store'])->name('content.store');
        Route::put('content/{contentPage}', [AdminContentPageController::class, 'update'])->name('content.update');

        Route::get('integrations', [IntegrationController::class, 'index'])->name('integrations.index');
        Route::post('integrations/{provider}/rotate', [IntegrationController::class, 'rotate'])->name('integrations.rotate');
    });

// Halaman konten publik (profil toko, kebijakan).
Route::get('pages/{slug}', [ContentPageController::class, 'show'])->name('content.show');

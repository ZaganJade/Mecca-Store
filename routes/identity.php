<?php

use App\Modules\Identity\Http\Controllers\Admin\InternalUserController;
use App\Modules\Identity\Http\Controllers\Admin\PermissionController;
use App\Modules\Identity\Http\Controllers\PasswordResetController;
use App\Modules\Identity\Infrastructure\IdentityGates;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::post('forgot-password', [PasswordResetController::class, 'sendResetLink'])
        ->middleware('throttle:6,1')
        ->name('password.email');

    Route::post('reset-password', [PasswordResetController::class, 'reset'])
        ->name('password.update');
});

// Matriks permission admin hanya owner (AC-15.2, FSD 2.4).
Route::middleware(['auth', 'verified', 'can:'.IdentityGates::OWNER_ONLY])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('permissions', [PermissionController::class, 'index'])->name('permissions.index');
        Route::put('permissions', [PermissionController::class, 'update'])->name('permissions.update');

        // Pengguna internal dikelola owner (UC-023, AKS-09).
        Route::get('users', [InternalUserController::class, 'index'])->name('users.index');
        Route::post('users', [InternalUserController::class, 'store'])->name('users.store');
        Route::patch('users/{user}', [InternalUserController::class, 'update'])->name('users.update');
    });

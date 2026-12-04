<?php

use App\Modules\Analytics\Http\Controllers\DashboardController;
use App\Modules\Identity\Infrastructure\IdentityGates;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'can:'.IdentityGates::ACCESS_ADMIN])
    ->get('admin/analytics', DashboardController::class)
    ->name('admin.analytics');

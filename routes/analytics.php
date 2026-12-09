<?php

use App\Modules\Analytics\Http\Controllers\Admin\ReportExportController;
use App\Modules\Analytics\Http\Controllers\CampaignSourceController;
use App\Modules\Analytics\Http\Controllers\DashboardController;
use App\Modules\Identity\Contracts\Permission;
use App\Modules\Identity\Infrastructure\IdentityGates;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'can:'.IdentityGates::ACCESS_ADMIN, 'can:'.Permission::AnalyticsView->value])
    ->get('admin/analytics', DashboardController::class)
    ->name('admin.analytics');

Route::middleware(['auth', 'verified', 'can:'.IdentityGates::ACCESS_ADMIN, 'can:'.Permission::AnalyticsView->value])
    ->get('admin/analytics/campaign-sources', CampaignSourceController::class)
    ->name('admin.analytics.campaign-sources');

Route::middleware(['auth', 'verified', 'can:'.IdentityGates::ACCESS_ADMIN, 'can:'.Permission::AnalyticsView->value])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('analytics/exports', [ReportExportController::class, 'index'])->name('analytics.exports.index');
        Route::post('analytics/exports', [ReportExportController::class, 'store'])->name('analytics.exports.store');

        // Unduhan memakai signed URL; `signed` middleware memvalidasi tanda tangan.
        Route::get('analytics/exports/{export}/download', [ReportExportController::class, 'download'])
            ->middleware('signed')
            ->name('analytics.exports.download');
    });

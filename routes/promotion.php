<?php

use App\Modules\Promotion\Http\Controllers\Admin\CampaignController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'can:publish-campaign'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('campaigns', [CampaignController::class, 'index'])->name('campaigns.index');
    Route::post('campaigns', [CampaignController::class, 'store'])->name('campaigns.store');
});

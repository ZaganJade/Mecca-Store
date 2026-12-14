<?php

use App\Modules\Customer\Http\Controllers\AccountDashboardController;
use App\Modules\Customer\Http\Controllers\Admin\AgentController;
use App\Modules\Customer\Http\Controllers\Admin\AgentLevelController;
use App\Modules\Customer\Http\Controllers\Admin\CustomerController;
use App\Modules\Customer\Http\Controllers\AgentApplicationController;
use App\Modules\Customer\Http\Controllers\CustomerAddressController;
use App\Modules\Identity\Contracts\Permission;
use App\Modules\Identity\Infrastructure\IdentityGates;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'can:'.IdentityGates::SHOP])->group(function () {
    Route::get('account', AccountDashboardController::class)->name('account.dashboard');
    Route::get('account/addresses', [CustomerAddressController::class, 'index'])->name('addresses.index');
    Route::post('account/addresses', [CustomerAddressController::class, 'store'])->name('addresses.store');
    Route::put('account/addresses/{address}', [CustomerAddressController::class, 'update'])->name('addresses.update');
    Route::delete('account/addresses/{address}', [CustomerAddressController::class, 'destroy'])->name('addresses.destroy');

    Route::get('account/agent', [AgentApplicationController::class, 'show'])->name('agent-application.show');
    Route::post('account/agent', [AgentApplicationController::class, 'store'])->name('agent-application.store');
});

Route::middleware(['auth', 'verified', 'can:'.IdentityGates::ACCESS_ADMIN, 'can:'.Permission::CustomerManage->value])->prefix('admin')->name('admin.')->group(function () {
    // Admin melihat pelanggan, riwayat order, dan mencatat catatan layanan (FR-032, UC-017).
    Route::get('customers', [CustomerController::class, 'index'])->name('customers.index');
    Route::get('customers/{customer}', [CustomerController::class, 'show'])->name('customers.show');
    Route::post('customers/{customer}/notes', [CustomerController::class, 'storeNote'])->name('customers.notes.store');
    Route::patch('customers/{customer}/status', [CustomerController::class, 'updateStatus'])->name('customers.status.update');

    Route::get('agents', [AgentController::class, 'index'])->name('agents.index');
    Route::get('agents/{agent}', [AgentController::class, 'show'])->name('agents.show');

    // Keputusan status, level, dan aturan agen hanya owner (AKS-02).
    Route::middleware('can:'.IdentityGates::OWNER_ONLY)->group(function () {
        Route::post('agents/{agent}/status', [AgentController::class, 'decide'])->name('agents.decide');
        Route::put('agents/{agent}/rules', [AgentController::class, 'updateRules'])->name('agents.rules');

        Route::get('agent-levels', [AgentLevelController::class, 'index'])->name('agent-levels.index');
        Route::put('agent-levels/{level}', [AgentLevelController::class, 'update'])->name('agent-levels.update');
    });
});

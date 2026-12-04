<?php

use App\Modules\Customer\Http\Controllers\CustomerAddressController;
use App\Modules\Identity\Infrastructure\IdentityGates;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'can:'.IdentityGates::SHOP])->group(function () {
    Route::get('account/addresses', [CustomerAddressController::class, 'index'])->name('addresses.index');
    Route::post('account/addresses', [CustomerAddressController::class, 'store'])->name('addresses.store');
    Route::put('account/addresses/{address}', [CustomerAddressController::class, 'update'])->name('addresses.update');
    Route::delete('account/addresses/{address}', [CustomerAddressController::class, 'destroy'])->name('addresses.destroy');
});

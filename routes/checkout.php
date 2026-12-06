<?php

use App\Modules\Checkout\Http\Controllers\Storefront\CheckoutController;
use Illuminate\Support\Facades\Route;

Route::get('checkout', [CheckoutController::class, 'show'])->name('checkout.show');
Route::post('checkout/address', [CheckoutController::class, 'address'])->name('checkout.address');
Route::post('checkout/shipping', [CheckoutController::class, 'shipping'])->name('checkout.shipping');
Route::post('checkout/restart', [CheckoutController::class, 'restart'])->name('checkout.restart');
Route::post('checkout/orders', [CheckoutController::class, 'store'])->name('checkout.orders');

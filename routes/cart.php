<?php

use App\Modules\Checkout\Http\Controllers\Storefront\CartController;
use Illuminate\Support\Facades\Route;

// Cart dapat dipakai guest maupun pelanggan yang login (AC-3.1..AC-3.3, AC-3.6).
Route::get('cart', [CartController::class, 'index'])->name('cart.index');
Route::post('cart/items', [CartController::class, 'store'])->name('cart.items.store');
Route::patch('cart/items/{cartItem}', [CartController::class, 'update'])->name('cart.items.update');
Route::delete('cart/items/{cartItem}', [CartController::class, 'destroy'])->name('cart.items.destroy');

<?php

use App\Modules\Checkout\Http\Controllers\Storefront\CheckoutController;
use Illuminate\Support\Facades\Route;

// SEC-05: langkah yang memanggil quote ongkir atau membentuk order dibatasi per user/IP;
// halaman checkout sendiri tidak, karena setiap langkah redirect ke sana.
Route::get('checkout', [CheckoutController::class, 'show'])->name('checkout.show');
Route::post('checkout/address', [CheckoutController::class, 'address'])->middleware('throttle:checkout')->name('checkout.address');
// Satu-satunya endpoint yang menerima kode voucher: batas lebih ketat melawan tebak kode.
Route::post('checkout/shipping', [CheckoutController::class, 'shipping'])->middleware('throttle:voucher')->name('checkout.shipping');
Route::post('checkout/restart', [CheckoutController::class, 'restart'])->name('checkout.restart');
Route::post('checkout/orders', [CheckoutController::class, 'store'])->middleware('throttle:checkout')->name('checkout.orders');

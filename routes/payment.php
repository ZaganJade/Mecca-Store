<?php

use App\Modules\Payment\Http\Controllers\Storefront\PaymentInstructionController;
use Illuminate\Support\Facades\Route;

Route::get('orders/{order}/payment', [PaymentInstructionController::class, 'show'])
    ->name('orders.payment.show');
Route::post('orders/{order}/payment/charge', [PaymentInstructionController::class, 'store'])
    ->name('orders.payment.store');
Route::get('orders/{order}/payment/return', [PaymentInstructionController::class, 'returnFromGateway'])
    ->name('orders.payment.return');

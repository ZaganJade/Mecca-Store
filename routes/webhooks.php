<?php

use App\Modules\Payment\Http\Controllers\PaymentWebhookController;
use Illuminate\Support\Facades\Route;

Route::post('/payments/{provider}', [PaymentWebhookController::class, 'handle'])
    ->name('payments.handle');

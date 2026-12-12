<?php

namespace App\Modules\Checkout\Contracts;

use App\Modules\Checkout\Domain\Cart;
use App\Modules\Checkout\Domain\CheckoutAttempt;

/**
 * Dipanggil Identity sebelum menghapus akun pelanggan tanpa order. Percobaan
 * checkout dibuat sebelum order ada dan menahan keranjang lewat FK restrict.
 */
final class CustomerCarts
{
    public function forget(int $userId): void
    {
        $cartIds = Cart::query()->where('user_id', $userId)->pluck('id');

        CheckoutAttempt::query()->whereIn('cart_id', $cartIds)->delete();
        Cart::query()->whereKey($cartIds)->delete();
    }
}

<?php

namespace App\Modules\Checkout\Actions;

use App\Modules\Checkout\Domain\Cart;
use App\Modules\Checkout\Domain\CartItem;
use App\Modules\Checkout\Domain\CheckoutAttempt;
use Illuminate\Support\Facades\DB;

/**
 * Menggabungkan cart pengunjung ke cart akun saat login (AC-3.6).
 *
 * SKU yang sama digabung jumlahnya; SKU yang belum ada dipindahkan tanpa
 * mengubah snapshot harga. Operasi atomic dan mengunci kedua cart.
 *
 * Percobaan checkout tamu menahan cart lewat FK restrict, jadi dihapus sebelum
 * cart tamu dihapus. Token-nya sudah tidak berlaku: listener login membuang
 * `checkout.token` dari sesi, dan order yang sudah terbentuk tidak bergantung
 * pada baris percobaan (preseden: Contracts/CustomerCarts).
 */
final class MergeGuestCartIntoAccount
{
    public function handle(int $userId, string $guestToken): void
    {
        if ($guestToken === '') {
            return;
        }

        DB::transaction(function () use ($userId, $guestToken): void {
            /** @var Cart|null $guest */
            $guest = Cart::query()
                ->where('guest_token', $guestToken)
                ->lockForUpdate()
                ->first();

            if ($guest === null) {
                return;
            }

            /** @var Cart|null $userCart */
            $userCart = Cart::query()
                ->where('user_id', $userId)
                ->lockForUpdate()
                ->first();

            if ($userCart === null) {
                $guest->user_id = $userId;
                $guest->guest_token = null;
                $guest->save();

                return;
            }

            if ($guest->is($userCart)) {
                return;
            }

            /** @var CartItem $guestItem */
            foreach ($guest->items()->lockForUpdate()->get() as $guestItem) {
                /** @var CartItem|null $existing */
                $existing = $userCart->items()
                    ->where('product_variant_id', $guestItem->product_variant_id)
                    ->lockForUpdate()
                    ->first();

                if ($existing !== null) {
                    $existing->qty = min(CartItem::MAX_QTY, $existing->qty + $guestItem->qty);
                    $existing->save();
                    $guestItem->delete();

                    continue;
                }

                $guestItem->cart_id = $userCart->id;
                $guestItem->save();
            }

            CheckoutAttempt::query()->where('cart_id', $guest->id)->delete();
            $guest->delete();
        });
    }
}

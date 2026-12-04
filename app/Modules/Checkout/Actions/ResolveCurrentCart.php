<?php

namespace App\Modules\Checkout\Actions;

use App\Modules\Checkout\Domain\Cart;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Menemukan atau membuat cart milik pengunjung/akun saat ini.
 *
 * Pengunjung memakai `cart_token` di session (bukan session id) supaya cart
 * tetap dapat digabung setelah Laravel meregenerasi session id saat login
 * (UC-004 pascakondisi).
 */
final class ResolveCurrentCart
{
    public const SESSION_KEY = 'cart_token';

    public function handle(Request $request): Cart
    {
        $userId = $request->user()?->getKey();

        if ($userId !== null) {
            /** @var Cart $cart */
            $cart = Cart::query()->firstOrCreate(['user_id' => (int) $userId]);

            return $cart;
        }

        $token = $request->session()->get(self::SESSION_KEY);

        if (! is_string($token) || $token === '') {
            $token = (string) Str::uuid();
            $request->session()->put(self::SESSION_KEY, $token);
        }

        /** @var Cart $cart */
        $cart = Cart::query()->firstOrCreate(['guest_token' => $token]);

        return $cart;
    }
}

<?php

namespace App\Modules\Checkout\Domain;

final class CheckoutReview
{
    /**
     * @param  array<string, mixed>  $draft
     * @param  array<string, mixed>  $selection
     * @param  array<string, mixed>  $preview
     */
    public static function fingerprint(int $cartId, array $draft, array $selection, array $preview): string
    {
        return hash('sha256', json_encode([
            $cartId, $draft, $selection,
            $preview['lines'], $preview['subtotal'], $preview['discount_total'], $preview['shipping_fee'],
            $preview['total'], $preview['agent_snapshot'], $preview['voucher_codes'],
        ], JSON_THROW_ON_ERROR));
    }
}

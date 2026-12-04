<?php

namespace App\Modules\Order\Domain;

/**
 * Jalur pembayaran saat order dibuat: online (T-O01) atau COD (T-O02).
 */
enum PaymentMethod: string
{
    case Online = 'online';
    case Cod = 'cod';

    public function placementTransition(): OrderTransition
    {
        return match ($this) {
            self::Online => OrderTransition::PlaceOnline,
            self::Cod => OrderTransition::PlaceCod,
        };
    }
}

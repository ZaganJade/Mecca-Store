<?php

namespace App\Modules\Checkout\Domain;

/**
 * Penyesuaian qty yang dilakukan saat cart dibuka kembali karena stok
 * tersedia berkurang (AC-3.4).
 */
final readonly class CartAdjustment
{
    public function __construct(
        public int $lineId,
        public string $name,
        public int $previousQty,
        public int $newQty,
    ) {}
}

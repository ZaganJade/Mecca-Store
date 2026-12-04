<?php

namespace App\Modules\Checkout\Domain;

/**
 * Isi cart siap tampil: baris, jumlah item, dan subtotal dari server.
 */
final readonly class CartSummary
{
    /**
     * @param  list<CartLine>  $lines
     */
    public function __construct(
        public array $lines,
        public int $itemCount,
        public int $subtotal,
        public bool $hasUnavailableItems,
    ) {}
}

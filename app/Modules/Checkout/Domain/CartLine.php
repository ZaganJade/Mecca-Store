<?php

namespace App\Modules\Checkout\Domain;

/**
 * Baris cart yang sudah diperkaya data SKU dari kontrak Catalog.
 *
 * Semua nominal integer rupiah dan subtotal dihitung server (AD-10).
 */
final readonly class CartLine
{
    public function __construct(
        public int $id,
        public int $variantId,
        public string $sku,
        public string $name,
        public ?string $variantLabel,
        public int $unitPrice,
        public int $qty,
        public int $subtotal,
        public bool $available,
    ) {}
}

<?php

namespace App\Modules\Checkout\Domain\Exceptions;

use RuntimeException;

/**
 * Jumlah yang diminta melebihi stok tersedia. Action cart membatasi qty
 * selama stok masih positif; exception ini dipakai saat stok habis.
 */
final class InsufficientStock extends RuntimeException
{
    public function __construct(
        public readonly int $variantId,
        public readonly int $available,
    ) {
        parent::__construct($available > 0
            ? "Stok tersedia hanya {$available} untuk SKU ini."
            : 'Stok produk ini sedang habis.');
    }

    public static function forVariant(int $variantId, int $available): self
    {
        return new self($variantId, $available);
    }
}

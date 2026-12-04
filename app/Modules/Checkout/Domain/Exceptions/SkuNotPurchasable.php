<?php

namespace App\Modules\Checkout\Domain\Exceptions;

use RuntimeException;

/**
 * SKU tidak ada, nonaktif, atau tidak lagi dapat dibeli.
 */
final class SkuNotPurchasable extends RuntimeException
{
    public static function forVariant(int $variantId): self
    {
        return new self("SKU varian #{$variantId} tidak ditemukan atau sudah tidak aktif.");
    }
}

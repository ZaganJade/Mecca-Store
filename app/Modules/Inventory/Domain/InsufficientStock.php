<?php

namespace App\Modules\Inventory\Domain;

use DomainException;

/**
 * Stok tersedia tidak cukup untuk SKU tertentu (kontrak AD-14).
 */
final class InsufficientStock extends DomainException
{
    public function __construct(
        public readonly int $skuId,
        public readonly int $available,
    ) {
        parent::__construct("Stok SKU {$skuId} tidak cukup; tersedia {$available}.");
    }
}

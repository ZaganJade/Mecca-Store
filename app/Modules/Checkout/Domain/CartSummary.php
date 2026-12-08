<?php

namespace App\Modules\Checkout\Domain;

/**
 * Isi cart siap tampil: baris, jumlah item, subtotal, dan tanda perubahan
 * harga/stok/status dari server.
 */
final readonly class CartSummary
{
    /**
     * @param  list<CartLine>  $lines
     * @param  list<CartAdjustment>  $adjustments
     * @param  array{label: string, description: string|null}|null  $promotion
     */
    public function __construct(
        public array $lines,
        public int $itemCount,
        public int $subtotal,
        public bool $hasUnavailableItems,
        public bool $hasStockIssues,
        public bool $hasPriceChanges,
        public array $adjustments = [],
        public ?array $promotion = null,
    ) {}
}

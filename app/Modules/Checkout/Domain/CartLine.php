<?php

namespace App\Modules\Checkout\Domain;

/**
 * Baris cart yang sudah diperkaya data SKU dan ketersediaan stok terbaru.
 *
 * `unitPrice` adalah snapshot retail saat item ditambahkan; `currentUnitPrice`
 * adalah harga yang berlaku saat cart dibuka (harga agen bila penampil agen
 * active, BRULE-11). `stockAvailable` null bila level agen hanya boleh melihat
 * status stok (PRD §12A). Semua nominal integer rupiah dihitung server (AD-10).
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
        public int $currentUnitPrice,
        public int $qty,
        public int $subtotal,
        public bool $available,
        public bool $inStock,
        public ?int $stockAvailable,
        public bool $overStock,
        public bool $priceChanged,
        public string $stockStatus,
        public int $retailUnitPrice,
        public bool $agentPrice,
    ) {}
}

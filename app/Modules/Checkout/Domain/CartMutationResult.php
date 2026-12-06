<?php

namespace App\Modules\Checkout\Domain;

/**
 * Hasil operasi tambah/ubah qty cart setelah dibatasi ketersediaan stok.
 *
 * `adjusted` benar bila qty yang diterapkan lebih kecil dari yang diminta;
 * `limitedByStock` membedakan pembatasan stok dari batas teknis MAX_QTY.
 */
final readonly class CartMutationResult
{
    public function __construct(
        public CartItem $item,
        public int $requestedQty,
        public int $appliedQty,
        public int $availableQty,
        public bool $adjusted,
        public bool $limitedByStock,
    ) {}
}

<?php

namespace App\Modules\Inventory\Contracts;

/**
 * Ketersediaan stok per SKU (FR-008). Implementasi default AD-14: on_hand dari seed,
 * reserved = 0 sampai reservasi (Story 4.2) dan movement/opname (Story 9.x).
 */
interface StockAvailability
{
    public function available(int $skuId): int;

    /**
     * @param  list<int>  $skuIds
     * @return array<int, int> sku_id => available; SKU tanpa saldo dianggap 0
     */
    public function availableMany(array $skuIds): array;
}

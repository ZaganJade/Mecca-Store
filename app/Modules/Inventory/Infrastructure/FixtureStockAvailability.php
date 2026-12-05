<?php

namespace App\Modules\Inventory\Infrastructure;

use App\Modules\Inventory\Contracts\StockAvailability;

/**
 * Implementasi default ketersediaan stok sebelum tabel `stock_balances`
 * tersedia (AD-14). Nilai sengaja diselaraskan dengan fixture SKU Catalog
 * agar cart dapat diuji end-to-end di Sprint 7.
 *
 * Saat Story 2.4/4.1 masuk, ganti binding container ke implementasi
 * Eloquent `StockBalanceAvailability` tanpa mengubah signature kontrak.
 */
final class FixtureStockAvailability implements StockAvailability
{
    /**
     * @var array<int, int> variant_id => on_hand (reserved = 0)
     */
    private array $levels = [
        1 => 10,
        2 => 3,
        3 => 25,
        4 => 0,
        5 => 100,
        6 => 0,
    ];

    public function available(int $skuId): int
    {
        return max(0, $this->levels[$skuId] ?? 0);
    }

    public function availableMany(array $skuIds): array
    {
        $result = [];

        foreach ($skuIds as $skuId) {
            $result[$skuId] = $this->available($skuId);
        }

        return $result;
    }
}

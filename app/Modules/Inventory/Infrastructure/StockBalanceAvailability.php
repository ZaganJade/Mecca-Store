<?php

namespace App\Modules\Inventory\Infrastructure;

use App\Modules\Inventory\Contracts\StockAvailability;
use App\Modules\Inventory\Domain\StockBalance;

final class StockBalanceAvailability implements StockAvailability
{
    public function available(int $skuId): int
    {
        return $this->availableMany([$skuId])[$skuId];
    }

    public function availableMany(array $skuIds): array
    {
        $balances = StockBalance::query()
            ->whereIn('product_variant_id', $skuIds)
            ->get()
            ->keyBy('product_variant_id');

        $result = [];

        foreach ($skuIds as $skuId) {
            $result[$skuId] = $balances->get($skuId)?->available() ?? 0;
        }

        return $result;
    }
}

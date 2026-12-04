<?php

namespace App\Modules\Catalog\Infrastructure;

use App\Modules\Catalog\Contracts\CatalogRetailPrices;
use App\Modules\Catalog\Domain\ProductVariant;

final class EloquentCatalogRetailPrices implements CatalogRetailPrices
{
    public function forSkus(array $skuIds): array
    {
        $prices = [];

        foreach (ProductVariant::query()->active()->whereKey($skuIds)->get(['id', 'price_retail']) as $variant) {
            $prices[$variant->id] = $variant->price_retail;
        }

        return $prices;
    }
}

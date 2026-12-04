<?php

namespace App\Modules\Catalog\Contracts;

interface CatalogRetailPrices
{
    /**
     * @param  list<int>  $skuIds
     * @return array<int, int> Retail prices keyed by active SKU ID.
     */
    public function forSkus(array $skuIds): array;
}

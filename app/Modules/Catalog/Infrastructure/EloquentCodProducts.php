<?php

namespace App\Modules\Catalog\Infrastructure;

use App\Modules\Catalog\Contracts\CodProducts;
use App\Modules\Catalog\Domain\Product;

final class EloquentCodProducts implements CodProducts
{
    public function allEligible(array $productIds): bool
    {
        $ids = array_unique($productIds);

        return Product::query()->whereKey($ids)->active()->where('cod_eligible', true)->count() === count($ids);
    }
}

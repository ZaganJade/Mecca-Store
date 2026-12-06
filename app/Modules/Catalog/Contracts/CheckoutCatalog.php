<?php

namespace App\Modules\Catalog\Contracts;

/** Data checkout tambahan tanpa mengubah signature SkuCatalog yang sudah dipakai Cart. */
interface CheckoutCatalog
{
    /**
     * @param  list<int>  $variantIds
     * @return array<int, CheckoutSku>
     */
    public function findMany(array $variantIds): array;
}

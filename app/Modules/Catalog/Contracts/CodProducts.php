<?php

namespace App\Modules\Catalog\Contracts;

interface CodProducts
{
    /** @param array<int, int> $productIds */
    public function allEligible(array $productIds): bool;
}

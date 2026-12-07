<?php

namespace App\Modules\Pricing\Contracts;

interface PriceQuote
{
    /** @param list<array{sku_id: int, quantity: int}> $lines */
    public function forCart(array $lines, ?int $customerId): CartPriceQuote;
}

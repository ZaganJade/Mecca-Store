<?php

namespace App\Modules\Shipping\Contracts\Data;

final readonly class ShippingQuoteRequest
{
    public function __construct(
        public string $origin,
        public string $destinationArea,
        public int $weightGram,
        public int $itemsValue,
    ) {}
}

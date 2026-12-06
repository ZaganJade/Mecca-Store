<?php

namespace App\Modules\Shipping\Contracts\Data;

final readonly class ShippingRate
{
    public function __construct(
        public string $courier,
        public string $service,
        public int $cost,
        public int $etdDays,
    ) {}
}

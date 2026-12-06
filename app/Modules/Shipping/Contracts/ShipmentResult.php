<?php

namespace App\Modules\Shipping\Contracts;

final readonly class ShipmentResult
{
    public function __construct(public string $awb, public ?string $labelUrl = null) {}
}

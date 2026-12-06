<?php

namespace App\Modules\Order\Contracts;

final readonly class PlacedOrder
{
    public function __construct(public int $id, public string $number, public string $confirmationUrl) {}
}

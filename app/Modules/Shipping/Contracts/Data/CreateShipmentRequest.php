<?php

namespace App\Modules\Shipping\Contracts\Data;

final readonly class CreateShipmentRequest
{
    /**
     * @param  array<string, mixed>  $recipient
     * @param  list<array<string, mixed>>  $items
     */
    public function __construct(
        public string $orderNumber,
        public ShippingRate $rate,
        public array $recipient,
        public array $items,
        public string $idempotencyKey,
    ) {}
}

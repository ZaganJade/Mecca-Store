<?php

namespace App\Modules\Shipping\Contracts;

final readonly class ShipmentRequest
{
    /**
     * @param  array{name: string, phone: string, address: string, area_code: string, postal_code: string}  $recipient
     * @param  list<array{sku: string, quantity: int}>  $items
     */
    public function __construct(
        public string $orderNumber,
        public ShippingRate $rate,
        public array $recipient,
        public array $items,
        public string $idempotencyKey,
    ) {}
}

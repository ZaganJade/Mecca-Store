<?php

namespace App\Modules\Order\Contracts;

final readonly class ReplacementOrderRequest
{
    /**
     * @param  array<string, mixed>  $shippingAddress
     * @param  list<array{variant_id: int, sku: string, name: string, quantity: int, unit_price: int}>  $lines
     */
    public function __construct(
        public string $returnNumber,
        public string $originOrderNumber,
        public int $customerId,
        public string $customerName,
        public string $customerEmail,
        public ?string $customerPhone,
        public array $shippingAddress,
        public array $lines,
        public int $actorId,
        public ?string $reason = null,
    ) {}
}

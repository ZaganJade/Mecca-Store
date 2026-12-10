<?php

namespace App\Modules\Order\Contracts;

use Carbon\CarbonImmutable;

final readonly class ReturnOrderSnapshot
{
    /** @param list<array{id: int, sku_id: int|null, sku: string, name: string, quantity: int, unit_price: int, discount_amount: int, line_total: int}> $items
     *  @param array<string, mixed> $shippingAddress */
    public function __construct(
        public int $id,
        public string $number,
        public ?int $customerId,
        public string $status,
        public ?CarbonImmutable $deliveredAt,
        public int $shippingFee,
        public array $items,
        public string $customerName = '',
        public string $customerEmail = '',
        public ?string $customerPhone = null,
        public array $shippingAddress = [],
    ) {}
}

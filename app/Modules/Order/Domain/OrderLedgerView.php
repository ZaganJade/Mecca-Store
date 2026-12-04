<?php

namespace App\Modules\Order\Domain;

use Carbon\CarbonImmutable;

final readonly class OrderLedgerView
{
    /**
     * @param  list<array{sku_id: int|null, quantity: int, line_total: int, discount_amount: int, unit_hpp: int|null}>  $lines
     */
    public function __construct(
        public int $orderId,
        public string $orderNumber,
        public string $paymentMethod,
        public int $shippingFee,
        public CarbonImmutable $placedAt,
        public array $lines,
    ) {}
}

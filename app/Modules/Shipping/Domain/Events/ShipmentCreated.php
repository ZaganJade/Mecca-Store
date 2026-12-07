<?php

namespace App\Modules\Shipping\Domain\Events;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

final class ShipmentCreated implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public readonly string $eventId,
        public readonly int $shipmentId,
        public readonly int $orderId,
        public readonly string $orderNumber,
        public readonly string $paymentMethod,
        public readonly string $courier,
        public readonly string $awb,
        public readonly CarbonImmutable $occurredAt,
    ) {}
}

<?php

namespace App\Modules\Shipping\Domain\Events;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

final class ShipmentStatusChanged implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public readonly string $eventId,
        public readonly int $shipmentId,
        public readonly int $orderId,
        public readonly string $fromStatus,
        public readonly string $toStatus,
        public readonly ?string $reason,
        public readonly CarbonImmutable $occurredAt,
    ) {}
}

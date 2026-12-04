<?php

namespace App\Modules\Order\Domain\Events;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Order baru dibuat (AD-12). Konsumen: Notification (konfirmasi), Analytics.
 */
final class OrderPlaced implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public readonly string $eventId,
        public readonly int $orderId,
        public readonly string $orderNumber,
        public readonly CarbonImmutable $occurredAt,
    ) {}
}

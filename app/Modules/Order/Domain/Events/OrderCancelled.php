<?php

namespace App\Modules\Order\Domain\Events;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Order dibatalkan (AD-12). Dikirim setelah commit.
 *
 * Konsumen: Inventory melepas reservasi (Story 4.2), Payment membuka jalur
 * refund bila requiresRefund (Story 12.4), Notification mengirim email (Story 7.4).
 * Listener wajib idempotent terhadap eventId.
 */
final class OrderCancelled implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public readonly string $eventId,
        public readonly int $orderId,
        public readonly string $orderNumber,
        public readonly string $previousStatus,
        public readonly bool $requiresRefund,
        public readonly bool $ownerException,
        public readonly CarbonImmutable $occurredAt,
    ) {}
}

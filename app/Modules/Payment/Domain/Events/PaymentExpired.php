<?php

namespace App\Modules\Payment\Domain\Events;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/** Payment online melewati batas waktu tanpa dibayar (FSD 5.3.3, T-O04). */
final class PaymentExpired implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public readonly string $eventId,
        public readonly int $orderId,
        public readonly int $amount,
        public readonly CarbonImmutable $occurredAt,
    ) {}
}

<?php

namespace App\Modules\Payment\Domain\Events;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

final class CodDiscrepancyFound implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public readonly string $eventId,
        public readonly int $codSettlementId,
        public readonly int $paymentId,
        public readonly int $orderId,
        public readonly int $expectedAmount,
        public readonly int $settledAmount,
        public readonly int $discrepancyAmount,
        public readonly string $reason,
        public readonly CarbonImmutable $occurredAt,
    ) {}
}

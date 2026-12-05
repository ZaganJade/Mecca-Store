<?php

namespace App\Modules\Payment\Domain\Events;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

final class PaymentFailed implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public readonly string $eventId,
        public readonly int $orderId,
        public readonly int $amount,
        public readonly CarbonImmutable $occurredAt,
        public readonly ?string $reason = null,
    ) {}
}

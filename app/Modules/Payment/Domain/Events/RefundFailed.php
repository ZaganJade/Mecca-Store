<?php

namespace App\Modules\Payment\Domain\Events;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

final readonly class RefundFailed implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public string $eventId,
        public int $refundId,
        public string $refundNumber,
        public int $paymentId,
        public int $orderId,
        public ?int $returnId,
        public ?string $returnNumber,
        public int $amount,
        public ?int $reconciliationItemId,
        public string $failureReason,
        public CarbonImmutable $occurredAt,
    ) {}
}

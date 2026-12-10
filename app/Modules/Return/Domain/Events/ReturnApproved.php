<?php

namespace App\Modules\Return\Domain\Events;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

final readonly class ReturnApproved implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public string $eventId,
        public int $returnId,
        public int $orderId,
        public string $returnNumber,
        public string $resolution,
        public bool $requiresPhysicalReturn,
        public CarbonImmutable $occurredAt,
    ) {}
}

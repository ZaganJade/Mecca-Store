<?php

namespace App\Modules\Pricing\Domain\Events;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Versi HPP baru diterbitkan (AD-12). Konsumen: Analytics.
 */
final class HppVersionPublished implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public readonly string $eventId,
        public readonly int $hppVersionId,
        public readonly int $skuId,
        public readonly int $total,
        public readonly bool $isComplete,
        public readonly CarbonImmutable $effectiveFrom,
        public readonly CarbonImmutable $occurredAt,
    ) {}
}

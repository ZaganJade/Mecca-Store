<?php

namespace App\Modules\Shipping\Contracts\Data;

use App\Modules\Shipping\Domain\ShipmentStatus;
use Carbon\CarbonImmutable;

final readonly class TrackingEvent
{
    /**
     * @param  array<string, mixed>  $rawPayload
     */
    public function __construct(
        public string $rawStatus,
        public ShipmentStatus $mappedStatus,
        public string $description,
        public ?string $location,
        public CarbonImmutable $occurredAt,
        public array $rawPayload,
    ) {}
}

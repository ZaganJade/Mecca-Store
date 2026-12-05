<?php

namespace App\Modules\Payment\Contracts\Data;

use App\Modules\Payment\Domain\PaymentStatus;
use Carbon\CarbonImmutable;

final readonly class WebhookEvent
{
    public function __construct(
        public string $provider,
        public string $providerEventId,
        public string $providerRef,
        public PaymentStatus $status,
        public int $amount,
        public CarbonImmutable $occurredAt,
    ) {}
}

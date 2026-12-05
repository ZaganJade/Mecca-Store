<?php

namespace App\Modules\Payment\Contracts\Data;

use Carbon\CarbonImmutable;

final readonly class CreateChargeRequest
{
    public function __construct(
        public string $orderNumber,
        public int $amount,
        public string $method,
        public string $customerEmail,
        public CarbonImmutable $expiresAt,
        public string $idempotencyKey,
    ) {}
}

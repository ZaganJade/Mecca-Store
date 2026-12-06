<?php

namespace App\Modules\Payment\Contracts\Data;

final readonly class RefundRequest
{
    public function __construct(
        public string $providerRef,
        public int $amount,
        public string $reason,
        public string $idempotencyKey,
    ) {}
}

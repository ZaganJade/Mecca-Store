<?php

namespace App\Modules\Payment\Contracts\Data;

final readonly class RefundResult
{
    public function __construct(
        public string $providerRefundRef,
        public string $status,
    ) {}
}

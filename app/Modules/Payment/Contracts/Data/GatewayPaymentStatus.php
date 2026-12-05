<?php

namespace App\Modules\Payment\Contracts\Data;

use App\Modules\Payment\Domain\PaymentStatus;
use Carbon\CarbonImmutable;

final readonly class GatewayPaymentStatus
{
    public function __construct(
        public string $providerRef,
        public PaymentStatus $status,
        public int $amount,
        public ?CarbonImmutable $paidAt,
    ) {}
}

<?php

namespace App\Modules\Payment\Contracts;

interface OrderPaymentLookup
{
    public function isPaid(int $orderId): bool;

    public function latestStatus(int $orderId): ?string;
}

<?php

namespace App\Modules\Payment\Infrastructure;

use App\Modules\Payment\Contracts\OrderPaymentLookup;
use App\Modules\Payment\Domain\Payment;
use App\Modules\Payment\Domain\PaymentStatus;

final class EloquentOrderPaymentLookup implements OrderPaymentLookup
{
    public function isPaid(int $orderId): bool
    {
        return Payment::query()
            ->where('order_id', $orderId)
            ->where('status', PaymentStatus::Paid)
            ->exists();
    }

    public function latestStatus(int $orderId): ?string
    {
        /** @var Payment|null $payment */
        $payment = Payment::query()
            ->where('order_id', $orderId)
            ->latest('id')
            ->first();

        return $payment?->status->value;
    }
}

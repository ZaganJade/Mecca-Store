<?php

namespace App\Modules\Order\Infrastructure;

use App\Modules\Order\Contracts\PaymentOrderLookup;
use App\Modules\Order\Domain\Order;
use App\Modules\Order\Domain\PaymentOrderSnapshot;

final class EloquentPaymentOrderLookup implements PaymentOrderLookup
{
    public function find(int $orderId, bool $forUpdate = false): ?PaymentOrderSnapshot
    {
        $query = Order::query();
        if ($forUpdate) {
            $query->lockForUpdate();
        }

        $order = $query->find($orderId);

        return $order === null ? null : new PaymentOrderSnapshot(
            id: $order->id,
            number: $order->order_number,
            email: $order->customer_email,
            total: $order->total,
            method: $order->payment_method,
            status: $order->status,
            expiresAt: $order->expires_at,
        );
    }
}

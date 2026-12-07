<?php

namespace App\Modules\Order\Infrastructure;

use App\Modules\Order\Contracts\CodDeliveryHistory;
use App\Modules\Order\Domain\Order;
use App\Modules\Order\Domain\OrderStatus;
use DateTimeInterface;

final class EloquentCodDeliveryHistory implements CodDeliveryHistory
{
    public function failedCount(int $customerId, DateTimeInterface $since): int
    {
        return Order::query()->where('customer_id', $customerId)
            ->whereIn('status', [OrderStatus::DeliveryFailed, OrderStatus::ReturnedToSender])
            ->where('placed_at', '>=', $since)->count();
    }
}

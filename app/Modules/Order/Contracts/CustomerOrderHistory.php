<?php

namespace App\Modules\Order\Contracts;

use App\Modules\Order\Domain\Order;

/**
 * Baca-saja untuk modul lain (AD-9): apakah pelanggan direferensikan order.
 * Retur selalu menunjuk order milik pelanggan yang sama, jadi ikut tercakup.
 */
final class CustomerOrderHistory
{
    public function exists(int $customerId): bool
    {
        return Order::query()->where('customer_id', $customerId)->exists();
    }
}

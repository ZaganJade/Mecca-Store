<?php

namespace App\Modules\Inventory\Contracts;

use App\Modules\Inventory\Domain\InsufficientStock;
use DateTimeInterface;

/**
 * Kontrak reservasi stok (AD-9/AD-14). Idempotent per order_id.
 */
interface StockReservations
{
    /**
     * @param  array<int, int>  $lines  sku_id => quantity
     *
     * @throws InsufficientStock
     */
    public function reserve(int $orderId, array $lines, DateTimeInterface $expiresAt): void;

    public function release(int $orderId, string $reason): void;

    public function commit(int $orderId): void;
}

<?php

namespace App\Modules\Inventory\Contracts;

use App\Modules\Inventory\Domain\InsufficientStock;
use App\Modules\Order\Domain\PaymentMethod;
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

    /**
     * Reserve stock using the live Settings expiry for the payment method.
     * Checkout should use this entry point instead of passing a literal TTL.
     *
     * @param  array<int, int>  $lines
     */
    public function reserveForPaymentMethod(int $orderId, array $lines, PaymentMethod $method): void;

    public function release(int $orderId, string $reason): void;

    public function commit(int $orderId): void;

    /**
     * True only after at least one reservation exists and all quantities were committed.
     */
    public function isCommitted(int $orderId): bool;
}

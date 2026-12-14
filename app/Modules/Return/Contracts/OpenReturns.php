<?php

namespace App\Modules\Return\Contracts;

interface OpenReturns
{
    public function existsForOrder(int $orderId): bool;

    /**
     * Ringkasan retur pelanggan untuk layanan admin (UC-017 langkah 3).
     *
     * @return array{total: int, open: int}
     */
    public function summaryForCustomer(int $customerId): array;
}

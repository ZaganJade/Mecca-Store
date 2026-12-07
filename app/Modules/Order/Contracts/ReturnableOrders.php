<?php

namespace App\Modules\Order\Contracts;

interface ReturnableOrders
{
    /** Implementasi mengunci order jika dipanggil dalam transaksi pengajuan retur. */
    public function findOwned(string $number, int $customerId): ?ReturnOrderSnapshot;

    public function findById(int $orderId): ?ReturnOrderSnapshot;
}

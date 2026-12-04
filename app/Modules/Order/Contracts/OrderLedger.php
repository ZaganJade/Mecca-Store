<?php

namespace App\Modules\Order\Contracts;

use App\Modules\Order\Domain\OrderLedgerView;

/**
 * Baca-saja data snapshot order untuk modul lain (AD-9), mis. Pricing yang
 * menyusun profit snapshot. Tidak membuka model Order ke luar modul.
 */
interface OrderLedger
{
    public function find(int $orderId): ?OrderLedgerView;
}

<?php

namespace App\Modules\Order\Contracts;

interface ReplacementOrderPlacement
{
    /**
     * Membuat order pengganti bernilai nol dan bertanda `replacement`.
     * Tidak memicu event penjualan/COD settlement, tetapi mengunci nomor sendiri.
     */
    public function place(ReplacementOrderRequest $request): PlacedOrder;
}

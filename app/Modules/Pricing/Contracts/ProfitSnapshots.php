<?php

namespace App\Modules\Pricing\Contracts;

use App\Modules\Pricing\Domain\OrderProfitSnapshot;

/**
 * Snapshot profit per order (DAT-19, FR-031).
 *
 * Dibuat sekali saat order dibuat; biaya yang baru diketahui kemudian (payment fee
 * dari Payment, ongkir aktual dari Shipping, refund dari Return) dicatat lewat method
 * di bawah dan profit dihitung ulang. Snapshot harga/diskon/HPP tidak pernah diubah.
 */
interface ProfitSnapshots
{
    public function capture(int $orderId): OrderProfitSnapshot;

    public function recordPaymentFee(int $orderId, int $fee): OrderProfitSnapshot;

    public function recordActualShipping(int $orderId, int $cost, int $subsidy = 0): OrderProfitSnapshot;

    public function recordOtherCost(int $orderId, int $amount): OrderProfitSnapshot;

    /**
     * @param  int  $itemAmount  bagian item dari refund succeeded (tanpa ongkir)
     * @param  int  $restockedHpp  HPP item yang direstock sehingga COGS-nya dibalik
     */
    public function applyRefund(int $orderId, int $itemAmount, int $restockedHpp): OrderProfitSnapshot;

    public function find(int $orderId): ?OrderProfitSnapshot;
}

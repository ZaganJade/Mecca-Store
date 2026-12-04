<?php

namespace App\Modules\Pricing\Domain;

/**
 * Rumus contribution profit per order sesuai metric dictionary PRD §12A (BRULE-15..17).
 *
 * - Omzet bersih = omzet item (sudah dikurangi diskon) - bagian item yang di-refund
 * - Biaya ongkir toko = max(0, ongkir aktual - ongkir yang dibayar pelanggan);
 *   sudah mencakup subsidi voucher sehingga subsidi tidak dikurangkan dua kali
 * - Profit = omzet bersih - HPP (setelah restock dibalik) - payment fee - biaya ongkir toko - biaya lain
 * - Diskon promo sudah ada di omzet, tidak dikurangkan lagi
 *
 * Nilai yang belum diketahui dihitung 0 dan membuat hasil berlabel estimate (BRULE-16).
 */
final class ContributionProfit
{
    public static function storeShippingCost(int $charged, ?int $actual): int
    {
        return max(0, ($actual ?? $charged) - $charged);
    }

    public static function calculate(OrderProfitSnapshot $s): int
    {
        return ($s->item_revenue - $s->refunded_item_amount)
            - ($s->hpp_total - $s->reversed_hpp)
            - ($s->payment_fee ?? 0)
            - self::storeShippingCost($s->shipping_charged, $s->shipping_actual)
            - $s->other_costs;
    }

    public static function isComplete(OrderProfitSnapshot $s): bool
    {
        return $s->hpp_complete && $s->payment_fee !== null && $s->shipping_actual !== null;
    }
}

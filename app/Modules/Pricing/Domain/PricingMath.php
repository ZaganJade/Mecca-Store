<?php

namespace App\Modules\Pricing\Domain;

use InvalidArgumentException;

/**
 * Perhitungan margin, profit, dan markup dalam integer rupiah & basis poin (AD-10, PRD §12A).
 *
 * Pembulatan dilakukan satu kali secara half-up (away from zero untuk nilai negatif)
 * di lapisan Domain agar seluruh modul mendapat angka konsisten tanpa float.
 */
final class PricingMath
{
    public const BPS_SCALE = 10_000;

    /**
     * Rumus PRD §12A: margin = (harga - HPP) / harga, dibulatkan half-up ke basis poin.
     */
    public static function marginBps(int $price, int $hpp): int
    {
        if ($price <= 0) {
            throw new InvalidArgumentException('Harga jual harus lebih besar dari nol.');
        }

        if ($hpp < 0) {
            throw new InvalidArgumentException('HPP tidak boleh negatif.');
        }

        $numerator = ($price - $hpp) * self::BPS_SCALE;

        if ($numerator >= 0) {
            return intdiv($numerator * 2 + $price, $price * 2);
        }

        return -intdiv((-$numerator) * 2 + $price, $price * 2);
    }

    public static function profitPerUnit(int $price, int $hpp): int
    {
        return $price - $hpp;
    }

    /**
     * Hitung harga jual dari HPP dan markup dalam basis poin:
     * harga = HPP + round_half_up(HPP * markup_bps / 10_000).
     */
    public static function priceFromMarkupBps(int $hpp, int $markupBps): int
    {
        if ($hpp < 0) {
            throw new InvalidArgumentException('HPP tidak boleh negatif.');
        }

        if ($markupBps < 0) {
            throw new InvalidArgumentException('Markup basis poin tidak boleh negatif.');
        }

        $delta = intdiv($hpp * $markupBps + 5_000, self::BPS_SCALE);

        return $hpp + $delta;
    }

    /**
     * Harga integer rupiah minimum yang secara eksak memenuhi rasio floor margin:
     * ceil(HPP * 10_000 / (10_000 - floorMarginBps)).
     */
    public static function minimumPriceForFloorBps(int $hpp, int $floorMarginBps): int
    {
        if ($hpp < 0) {
            throw new InvalidArgumentException('HPP tidak boleh negatif.');
        }

        if ($floorMarginBps >= self::BPS_SCALE) {
            throw new InvalidArgumentException('Floor margin harus kurang dari 10000 bps.');
        }

        if ($hpp === 0 || $floorMarginBps <= 0) {
            return max(1, $hpp);
        }

        $denominator = self::BPS_SCALE - $floorMarginBps;

        return max(1, intdiv($hpp * self::BPS_SCALE + $denominator - 1, $denominator));
    }

    public static function formatBpsPercent(int $bps): string
    {
        $sign = $bps < 0 ? '-' : '';
        $abs = abs($bps);
        $whole = intdiv($abs, 100);
        $fraction = $abs % 100;

        return sprintf('%s%d,%02d%%', $sign, $whole, $fraction);
    }
}

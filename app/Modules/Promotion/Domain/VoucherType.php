<?php

namespace App\Modules\Promotion\Domain;

/**
 * Jenis voucher (FR-011, BRULE-18).
 *
 * `item` memotong subtotal item; `free_shipping` mensubsidi ongkir dengan
 * plafon per voucher (PRD 12A: seed Rp20.000). Nilai `item` dan `free_shipping`
 * sengaja sama dengan key `promo.max_vouchers` agar aturan stacking 13.2
 * dapat membaca keduanya tanpa pemetaan tambahan.
 */
enum VoucherType: string
{
    case Item = 'item';
    case FreeShipping = 'free_shipping';

    public function label(): string
    {
        return match ($this) {
            self::Item => 'Diskon item',
            self::FreeShipping => 'Subsidi ongkir',
        };
    }
}

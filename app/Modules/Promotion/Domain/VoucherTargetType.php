<?php

namespace App\Modules\Promotion\Domain;

/**
 * Target voucher (FR-011, BRULE-18): produk atau kategori.
 *
 * Voucher tanpa target berlaku untuk semua produk.
 */
enum VoucherTargetType: string
{
    case Product = 'product';
    case Category = 'category';

    public function label(): string
    {
        return match ($this) {
            self::Product => 'Produk',
            self::Category => 'Kategori',
        };
    }
}

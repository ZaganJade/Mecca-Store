<?php

namespace App\Modules\Checkout\Domain;

/**
 * Alasan COD tidak dapat dipilih (FR-013, BRULE-09).
 */
enum CodRejectionReason: string
{
    case AreaNotCovered = 'area_not_covered';
    case AboveMaxValue = 'above_max_value';
    case ProductNotEligible = 'product_not_eligible';
    case TooManyFailedDeliveries = 'too_many_failed_deliveries';

    public function message(): string
    {
        return match ($this) {
            self::AreaNotCovered => 'COD belum tersedia untuk wilayah pengiriman ini.',
            self::AboveMaxValue => 'Total order melebihi batas COD.',
            self::ProductNotEligible => 'Ada produk yang tidak mendukung COD.',
            self::TooManyFailedDeliveries => 'COD tidak tersedia untuk akun ini.',
        };
    }
}

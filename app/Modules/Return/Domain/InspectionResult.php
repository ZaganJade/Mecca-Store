<?php

namespace App\Modules\Return\Domain;

/**
 * Hasil inspeksi barang retur (FR-036, BRULE-21). Hanya `Layak` yang boleh
 * menambah stok kembali; selain itu barang tidak masuk saldo.
 */
enum InspectionResult: string
{
    case Layak = 'resellable';
    case TidakLayak = 'not_resellable';

    public function label(): string
    {
        return match ($this) {
            self::Layak => 'Layak direstock',
            self::TidakLayak => 'Tidak layak',
        };
    }

    public function allowsRestock(): bool
    {
        return $this === self::Layak;
    }
}

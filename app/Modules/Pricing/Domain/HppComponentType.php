<?php

namespace App\Modules\Pricing\Domain;

/**
 * Jenis komponen biaya HPP (FR-026). Komponen wajib dibaca dari setting
 * `hpp.required_components` (PRD §12A); overhead dan lainnya opsional.
 */
enum HppComponentType: string
{
    case Bahan = 'bahan';
    case Aksesori = 'aksesori';
    case TenagaKerja = 'tenaga_kerja';
    case Packaging = 'packaging';
    case Overhead = 'overhead';
    case Lainnya = 'lainnya';

    public function label(): string
    {
        return match ($this) {
            self::Bahan => 'Bahan',
            self::Aksesori => 'Aksesori',
            self::TenagaKerja => 'Tenaga kerja / jasa jahit',
            self::Packaging => 'Packaging',
            self::Overhead => 'Overhead per unit',
            self::Lainnya => 'Biaya lain',
        };
    }
}

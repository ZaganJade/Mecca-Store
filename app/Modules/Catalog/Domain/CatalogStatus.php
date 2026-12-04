<?php

namespace App\Modules\Catalog\Domain;

/**
 * Status publikasi kategori dan produk (FR-004, FR-005).
 *
 * FSD 5.3 hanya mengatur status transaksi; status katalog memakai dua nilai ini.
 */
enum CatalogStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Aktif',
            self::Inactive => 'Nonaktif',
        };
    }
}

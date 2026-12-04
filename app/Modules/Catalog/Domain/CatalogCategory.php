<?php

namespace App\Modules\Catalog\Domain;

/**
 * Kategori publik beserta jumlah produk aktif di dalamnya.
 */
final readonly class CatalogCategory
{
    public function __construct(
        public int $id,
        public string $name,
        public string $slug,
        public int $productCount,
    ) {}
}

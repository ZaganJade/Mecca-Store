<?php

namespace App\Modules\Catalog\Contracts;

use App\Modules\Catalog\Domain\CatalogCategory;
use App\Modules\Catalog\Domain\CatalogPage;
use App\Modules\Catalog\Domain\CatalogSearch;

/**
 * Kontrak baca katalog publik (AD-14).
 *
 * Implementasi default saat ini adalah fixture in-memory di
 * `Infrastructure/FixtureProductCatalog`. Saat Story 2.1/2.2/2.4 masuk,
 * ganti binding container ke implementasi Eloquent tanpa mengubah signature:
 * hanya produk aktif (dan kategori aktif) yang boleh keluar dari kontrak ini.
 */
interface ProductCatalog
{
    /**
     * Kategori aktif beserta jumlah produk aktif.
     *
     * @return list<CatalogCategory>
     */
    public function categories(): array;

    /**
     * Produk aktif yang cocok dengan pencarian/filter, terurut, dan terpaginasikan.
     */
    public function search(CatalogSearch $search): CatalogPage;
}

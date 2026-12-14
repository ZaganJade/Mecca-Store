<?php

namespace App\Modules\Catalog\Contracts;

use App\Modules\Catalog\Domain\CatalogCategory;
use App\Modules\Catalog\Domain\CatalogPage;
use App\Modules\Catalog\Domain\CatalogSearch;

/**
 * Kontrak baca katalog publik (AD-14).
 *
 * Implementasinya `Infrastructure/EloquentProductCatalog`, yang membaca tabel
 * Catalog. Hanya produk aktif dengan kategori aktif dan minimal satu SKU aktif
 * yang boleh keluar dari kontrak ini.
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

    /**
     * Nilai atribut SKU aktif untuk filter katalog (FR-007).
     *
     * @return array{sizes: list<string>, colors: list<string>}
     */
    public function attributeOptions(): array;
}

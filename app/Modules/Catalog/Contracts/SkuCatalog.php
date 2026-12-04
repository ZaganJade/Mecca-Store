<?php

namespace App\Modules\Catalog\Contracts;

use App\Modules\Catalog\Domain\SkuSnapshot;

/**
 * Kontrak baca SKU untuk modul konsumen (AD-9, AD-14).
 *
 * Implementasi default saat ini adalah fixture in-memory di
 * `Infrastructure/FixtureSkuCatalog`. Saat Story 2.1/2.2/2.4 masuk, ganti
 * binding container ke implementasi Eloquent `product_variants` tanpa
 * mengubah signature. Kontrak ini hanya boleh mengembalikan SKU aktif.
 */
interface SkuCatalog
{
    /**
     * SKU aktif berdasarkan id varian; null bila tidak ada atau nonaktif.
     */
    public function find(int $variantId): ?SkuSnapshot;

    /**
     * @param  list<int>  $variantIds
     * @return array<int, SkuSnapshot> variant_id => snapshot; SKU nonaktif tidak disertakan
     */
    public function findMany(array $variantIds): array;
}

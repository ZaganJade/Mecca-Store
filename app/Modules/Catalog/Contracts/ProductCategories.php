<?php

namespace App\Modules\Catalog\Contracts;

/**
 * Kontrak baca pemetaan produk ke kategori untuk modul lain (AD-9, AD-14).
 *
 * Dipakai modul Promotion untuk mencocokkan target voucher kategori tanpa
 * membaca tabel Catalog secara langsung.
 */
interface ProductCategories
{
    /**
     * @param  list<int>  $productIds
     * @return array<int, int> product_id => category_id
     */
    public function forProducts(array $productIds): array;
}

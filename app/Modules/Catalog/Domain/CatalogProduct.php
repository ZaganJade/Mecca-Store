<?php

namespace App\Modules\Catalog\Domain;

/**
 * Baris produk yang aman ditampilkan ke publik.
 *
 * Harga selalu integer rupiah (AD-10); React hanya memformat.
 */
final readonly class CatalogProduct
{
    public function __construct(
        public int $id,
        public string $name,
        public string $slug,
        public ?string $description,
        public int $categoryId,
        public string $categoryName,
        public string $categorySlug,
        public int $price,
        public ?string $imageUrl = null,
    ) {}
}

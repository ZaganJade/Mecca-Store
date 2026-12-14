<?php

namespace App\Modules\Catalog\Domain;

/**
 * Parameter pencarian, filter, urutan, dan halaman katalog publik.
 *
 * DTO ini sengaja tidak menyentuh HTTP; controller yang memvalidasi request
 * lalu membentuk nilai yang sudah bersih.
 */
final readonly class CatalogSearch
{
    public function __construct(
        public ?string $keyword = null,
        public ?string $categorySlug = null,
        public CatalogSort $sort = CatalogSort::Newest,
        public int $page = 1,
        public int $perPage = 12,
        public ?string $size = null,
        public ?string $color = null,
        public ?int $minPrice = null,
        public ?int $maxPrice = null,
    ) {}
}

<?php

namespace App\Modules\Catalog\Domain;

/**
 * Data SKU minimum yang dibutuhkan modul lain (mis. Cart) untuk menampilkan
 * dan memvalidasi varian tanpa membaca tabel Catalog secara langsung (AD-9).
 *
 * Harga selalu integer rupiah (AD-10).
 */
final readonly class SkuSnapshot
{
    public function __construct(
        public int $variantId,
        public string $sku,
        public string $productName,
        public string $productSlug,
        public ?string $size,
        public ?string $color,
        public int $price,
        public ?string $imageUrl = null,
    ) {}

    public function variantLabel(): ?string
    {
        $parts = array_values(array_filter(
            [$this->size, $this->color],
            static fn (?string $value): bool => $value !== null && $value !== '',
        ));

        return $parts === [] ? null : implode(' / ', $parts);
    }
}

<?php

namespace App\Modules\Catalog\Infrastructure;

use App\Modules\Catalog\Contracts\SkuCatalog;
use App\Modules\Catalog\Domain\SkuSnapshot;

/**
 * Implementasi default SKU sebelum tabel Catalog tersedia (AD-14).
 *
 * Bentuk data sengaja diselaraskan dengan `ProductVariant` pada branch
 * Story 2.2 (`id`, `sku`, `size`, `color`, `price_retail`, status aktif,
 * relasi `product.name` dan `product.slug`) agar penggantian ke query
 * Eloquent tidak mengubah kontrak maupun resource Cart.
 */
final class FixtureSkuCatalog implements SkuCatalog
{
    /**
     * ID tetap untuk test dan demo sebelum data seed Catalog tersedia.
     */
    public const ACTIVE_VARIANT_ID = 1;

    public const INACTIVE_VARIANT_ID = 6;

    /**
     * @var list<array{
     *     variant_id: int,
     *     sku: string,
     *     product_name: string,
     *     product_slug: string,
     *     size: ?string,
     *     color: ?string,
     *     price: int,
     *     image_url: ?string,
     *     active: bool
     * }>
     */
    private array $rows = [
        [
            'variant_id' => 1,
            'sku' => 'DBP-MAROON-M',
            'product_name' => 'Dress Batik Parang',
            'product_slug' => 'dress-batik-parang',
            'size' => 'M',
            'color' => 'Maroon',
            'price' => 289000,
            'image_url' => '/images/products/product-1.webp',
            'active' => true,
        ],
        [
            'variant_id' => 2,
            'sku' => 'DML-COKELAT-L',
            'product_name' => 'Dress Midi Lurik',
            'product_slug' => 'dress-midi-lurik',
            'size' => 'L',
            'color' => 'Cokelat',
            'price' => 315000,
            'image_url' => '/images/products/product-2.webp',
            'active' => true,
        ],
        [
            'variant_id' => 3,
            'sku' => 'BVP-KREM-S',
            'product_name' => 'Blouse Voal Polos',
            'product_slug' => 'blouse-voal-polos',
            'size' => 'S',
            'color' => 'Krem',
            'price' => 149000,
            'image_url' => '/images/products/product-5.webp',
            'active' => true,
        ],
        [
            'variant_id' => 4,
            'sku' => 'OKM-HITAM-ALL',
            'product_name' => 'Outerwear Kimono',
            'product_slug' => 'outerwear-kimono',
            'size' => 'All Size',
            'color' => 'Hitam',
            'price' => 275000,
            'image_url' => '/images/products/product-8.webp',
            'active' => true,
        ],
        [
            'variant_id' => 5,
            'sku' => 'APS-NAVY-ONE',
            'product_name' => 'Aksesoris Pashmina',
            'product_slug' => 'aksesoris-pashmina',
            'size' => 'One Size',
            'color' => 'Navy',
            'price' => 99000,
            'image_url' => '/images/products/product-11.webp',
            'active' => true,
        ],
        [
            'variant_id' => 6,
            'sku' => 'BAR-ARSIP-S',
            'product_name' => 'Blouse Arsip Musim Lalu',
            'product_slug' => 'blouse-arsip-musim-lalu',
            'size' => 'S',
            'color' => 'Abu',
            'price' => 2000,
            'image_url' => null,
            'active' => false,
        ],
    ];

    public function find(int $variantId): ?SkuSnapshot
    {
        foreach ($this->rows as $row) {
            if ($row['variant_id'] === $variantId) {
                return $row['active'] ? $this->toSnapshot($row) : null;
            }
        }

        return null;
    }

    public function findMany(array $variantIds): array
    {
        $wanted = array_fill_keys($variantIds, true);
        $snapshots = [];

        foreach ($this->rows as $row) {
            if (! $row['active'] || ! isset($wanted[$row['variant_id']])) {
                continue;
            }

            $snapshots[$row['variant_id']] = $this->toSnapshot($row);
        }

        return $snapshots;
    }

    /**
     * @param  array{
     *     variant_id: int,
     *     sku: string,
     *     product_name: string,
     *     product_slug: string,
     *     size: ?string,
     *     color: ?string,
     *     price: int,
     *     image_url: ?string,
     *     active: bool
     * }  $row
     */
    private function toSnapshot(array $row): SkuSnapshot
    {
        return new SkuSnapshot(
            variantId: $row['variant_id'],
            sku: $row['sku'],
            productName: $row['product_name'],
            productSlug: $row['product_slug'],
            size: $row['size'],
            color: $row['color'],
            price: $row['price'],
            imageUrl: $row['image_url'],
        );
    }
}

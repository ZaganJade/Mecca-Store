<?php

namespace App\Modules\Catalog\Infrastructure;

use App\Modules\Catalog\Contracts\ProductCatalog;
use App\Modules\Catalog\Domain\CatalogCategory;
use App\Modules\Catalog\Domain\CatalogPage;
use App\Modules\Catalog\Domain\CatalogProduct;
use App\Modules\Catalog\Domain\CatalogSearch;
use App\Modules\Catalog\Domain\CatalogSort;
use Closure;

/**
 * Implementasi default katalog publik sebelum tabel Catalog tersedia (AD-14).
 *
 * Data sengaja memuat produk/kategori nonaktif agar filter status dapat diuji.
 * Implementasi Eloquent nanti wajib menerapkan `active()` pada produk dan
 * kategori, lalu mengganti binding `ProductCatalog` di AppServiceProvider.
 */
final class FixtureProductCatalog implements ProductCatalog
{
    /**
     * @var list<array{id: int, name: string, slug: string, active: bool, sort_order: int}>
     */
    private array $categoryRows = [
        ['id' => 1, 'name' => 'Dress', 'slug' => 'dress', 'active' => true, 'sort_order' => 1],
        ['id' => 2, 'name' => 'Blouse', 'slug' => 'blouse', 'active' => true, 'sort_order' => 2],
        ['id' => 3, 'name' => 'Outerwear', 'slug' => 'outerwear', 'active' => true, 'sort_order' => 3],
        ['id' => 4, 'name' => 'Aksesoris', 'slug' => 'aksesoris', 'active' => true, 'sort_order' => 4],
        ['id' => 5, 'name' => 'Koleksi Arsip', 'slug' => 'arsip', 'active' => false, 'sort_order' => 99],
    ];

    /**
     * @var list<array{id: int, name: string, slug: string, description: ?string, category_slug: string, price: int, image_url: ?string, active: bool}>
     */
    private array $productRows = [
        [
            'id' => 1,
            'name' => 'Dress Batik Parang',
            'slug' => 'dress-batik-parang',
            'description' => 'Dress batik motif parang dengan potongan A-line.',
            'category_slug' => 'dress',
            'price' => 289000,
            'image_url' => '/images/products/product-1.webp',
            'active' => true,
        ],
        [
            'id' => 2,
            'name' => 'Dress Midi Lurik',
            'slug' => 'dress-midi-lurik',
            'description' => 'Dress midi kain lurik nyaman untuk sehari-hari.',
            'category_slug' => 'dress',
            'price' => 315000,
            'image_url' => '/images/products/product-2.webp',
            'active' => true,
        ],
        [
            'id' => 3,
            'name' => 'Dress Pesta Satin',
            'slug' => 'dress-pesta-satin',
            'description' => 'Dress satin untuk acara pesta dan formal.',
            'category_slug' => 'dress',
            'price' => 459000,
            'image_url' => '/images/products/product-3.webp',
            'active' => true,
        ],
        [
            'id' => 4,
            'name' => 'Dress Casual Katun',
            'slug' => 'dress-casual-katun',
            'description' => 'Dress katun santai dengan saku samping.',
            'category_slug' => 'dress',
            'price' => 199000,
            'image_url' => '/images/products/product-4.webp',
            'active' => true,
        ],
        [
            'id' => 5,
            'name' => 'Blouse Voal Polos',
            'slug' => 'blouse-voal-polos',
            'description' => 'Blouse voal polos yang ringan dan mudah dipadukan.',
            'category_slug' => 'blouse',
            'price' => 149000,
            'image_url' => '/images/products/product-5.webp',
            'active' => true,
        ],
        [
            'id' => 6,
            'name' => 'Blouse Tunik Brokat',
            'slug' => 'blouse-tunik-brokat',
            'description' => 'Tunik brokat dengan detail bordir halus.',
            'category_slug' => 'blouse',
            'price' => 249000,
            'image_url' => '/images/products/product-6.webp',
            'active' => true,
        ],
        [
            'id' => 7,
            'name' => 'Blouse Linen Lengan Panjang',
            'slug' => 'blouse-linen-lengan-panjang',
            'description' => 'Blouse linen lengan panjang, adem untuk kerja.',
            'category_slug' => 'blouse',
            'price' => 189000,
            'image_url' => '/images/products/product-7.webp',
            'active' => true,
        ],
        [
            'id' => 8,
            'name' => 'Outerwear Kimono',
            'slug' => 'outerwear-kimono',
            'description' => 'Kimono outer dengan motif tenun tradisional.',
            'category_slug' => 'outerwear',
            'price' => 275000,
            'image_url' => '/images/products/product-8.webp',
            'active' => true,
        ],
        [
            'id' => 9,
            'name' => 'Outerwear Blazer Kancing',
            'slug' => 'outerwear-blazer-kancing',
            'description' => 'Blazer kancing satu baris untuk tampilan rapi.',
            'category_slug' => 'outerwear',
            'price' => 389000,
            'image_url' => '/images/products/product-9.webp',
            'active' => true,
        ],
        [
            'id' => 10,
            'name' => 'Outerwear Cardigan Rajut',
            'slug' => 'outerwear-cardigan-rajut',
            'description' => 'Cardigan rajut lembut dengan saku depan.',
            'category_slug' => 'outerwear',
            'price' => 229000,
            'image_url' => '/images/products/product-10.webp',
            'active' => true,
        ],
        [
            'id' => 11,
            'name' => 'Aksesoris Pashmina',
            'slug' => 'aksesoris-pashmina',
            'description' => 'Pashmina warna netral dengan tekstur lembut.',
            'category_slug' => 'aksesoris',
            'price' => 99000,
            'image_url' => '/images/products/product-11.webp',
            'active' => true,
        ],
        [
            'id' => 12,
            'name' => 'Aksesoris Hijab Segi Empat',
            'slug' => 'aksesoris-hijab-segi-empat',
            'description' => 'Hijab segi empat bahan voal mudah dibentuk.',
            'category_slug' => 'aksesoris',
            'price' => 79000,
            'image_url' => '/images/products/product-12.webp',
            'active' => true,
        ],
        [
            'id' => 13,
            'name' => 'Aksesoris Bros Mutiara',
            'slug' => 'aksesoris-bros-mutiara',
            'description' => 'Bros mutiara sintetis untuk pelengkap hijab.',
            'category_slug' => 'aksesoris',
            'price' => 45000,
            'image_url' => '/images/products/product-13.webp',
            'active' => true,
        ],
        [
            'id' => 14,
            'name' => 'Blouse Shirt Oxford',
            'slug' => 'blouse-shirt-oxford',
            'description' => 'Kemeja oxford dengan kerah klasik.',
            'category_slug' => 'blouse',
            'price' => 209000,
            'image_url' => '/images/products/product-14.webp',
            'active' => true,
        ],
        // Produk nonaktif: tidak boleh muncul di daftar, cari, filter, urutan, atau pagination (AC-2.3).
        [
            'id' => 90,
            'name' => 'Dress Sample Lama',
            'slug' => 'dress-sample-lama',
            'description' => 'Arsip internal butik dengan kode zuriat.',
            'category_slug' => 'dress',
            'price' => 1000,
            'image_url' => null,
            'active' => false,
        ],
        [
            'id' => 91,
            'name' => 'Blouse Arsip Musim Lalu',
            'slug' => 'blouse-arsip-musim-lalu',
            'description' => 'Stok lama yang tidak dijual lagi.',
            'category_slug' => 'blouse',
            'price' => 2000,
            'image_url' => null,
            'active' => false,
        ],
        // Produk aktif di kategori nonaktif juga tidak boleh muncul di katalog publik.
        [
            'id' => 92,
            'name' => 'Produk Kategori Arsip',
            'slug' => 'produk-kategori-arsip',
            'description' => 'Produk contoh di kategori yang sudah dinonaktifkan.',
            'category_slug' => 'arsip',
            'price' => 3000,
            'image_url' => null,
            'active' => true,
        ],
    ];

    /**
     * @var array<string, array{id: int, name: string, slug: string, active: bool, sort_order: int}>
     */
    private array $categoriesBySlug = [];

    public function __construct()
    {
        foreach ($this->categoryRows as $category) {
            $this->categoriesBySlug[$category['slug']] = $category;
        }
    }

    public function categories(): array
    {
        $activeCategorySlugs = $this->activeCategorySlugs();
        $counts = [];

        foreach ($this->productRows as $product) {
            if (! $product['active'] || ! isset($activeCategorySlugs[$product['category_slug']])) {
                continue;
            }

            $counts[$product['category_slug']] = ($counts[$product['category_slug']] ?? 0) + 1;
        }

        $categories = [];

        foreach ($this->categoryRows as $category) {
            if (! $category['active']) {
                continue;
            }

            $categories[] = new CatalogCategory(
                id: $category['id'],
                name: $category['name'],
                slug: $category['slug'],
                productCount: $counts[$category['slug']] ?? 0,
            );
        }

        return $categories;
    }

    public function search(CatalogSearch $search): CatalogPage
    {
        $activeCategorySlugs = $this->activeCategorySlugs();
        $keyword = $search->keyword === null ? null : mb_strtolower($search->keyword);

        $rows = array_values(array_filter(
            $this->productRows,
            function (array $product) use ($search, $activeCategorySlugs, $keyword): bool {
                if (! $product['active'] || ! isset($activeCategorySlugs[$product['category_slug']])) {
                    return false;
                }

                if ($search->categorySlug !== null && $product['category_slug'] !== $search->categorySlug) {
                    return false;
                }

                if ($keyword === null) {
                    return true;
                }

                $categoryName = $this->categoriesBySlug[$product['category_slug']]['name'] ?? '';
                $haystack = mb_strtolower(implode(' ', [
                    $product['name'],
                    $product['description'] ?? '',
                    $categoryName,
                ]));

                return str_contains($haystack, $keyword);
            },
        ));

        usort($rows, $this->comparator($search->sort));

        $total = count($rows);
        $perPage = max(1, $search->perPage);
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $search->page), $lastPage);
        $offset = ($page - 1) * $perPage;
        $pagedRows = array_slice($rows, $offset, $perPage);

        $items = array_map(fn (array $product): CatalogProduct => $this->toProduct($product), $pagedRows);

        return new CatalogPage(
            items: $items,
            total: $total,
            page: $page,
            perPage: $perPage,
        );
    }

    /**
     * @return array<string, true>
     */
    private function activeCategorySlugs(): array
    {
        $slugs = [];

        foreach ($this->categoryRows as $category) {
            if ($category['active']) {
                $slugs[$category['slug']] = true;
            }
        }

        return $slugs;
    }

    /**
     * @param  array{id: int, name: string, slug: string, description: ?string, category_slug: string, price: int, image_url: ?string, active: bool}  $product
     */
    private function toProduct(array $product): CatalogProduct
    {
        $category = $this->categoriesBySlug[$product['category_slug']] ?? [
            'id' => 0,
            'name' => '',
            'slug' => '',
            'active' => false,
            'sort_order' => 0,
        ];

        return new CatalogProduct(
            id: $product['id'],
            name: $product['name'],
            slug: $product['slug'],
            description: $product['description'],
            categoryId: $category['id'],
            categoryName: $category['name'],
            categorySlug: $category['slug'],
            price: $product['price'],
            imageUrl: $product['image_url'],
        );
    }

    /**
     * @return Closure(array{id: int, name: string, slug: string, description: ?string, category_slug: string, price: int, image_url: ?string, active: bool}, array{id: int, name: string, slug: string, description: ?string, category_slug: string, price: int, image_url: ?string, active: bool}): int
     */
    private function comparator(CatalogSort $sort): Closure
    {
        return match ($sort) {
            CatalogSort::Newest => static fn (array $a, array $b): int => $b['id'] <=> $a['id'],
            CatalogSort::PriceAsc => static fn (array $a, array $b): int => [$a['price'], $a['id']] <=> [$b['price'], $b['id']],
            CatalogSort::PriceDesc => static fn (array $a, array $b): int => [$b['price'], $b['id']] <=> [$a['price'], $a['id']],
            CatalogSort::NameAsc => static fn (array $a, array $b): int => strcasecmp($a['name'], $b['name']) ?: ($a['id'] <=> $b['id']),
            CatalogSort::NameDesc => static fn (array $a, array $b): int => strcasecmp($b['name'], $a['name']) ?: ($a['id'] <=> $b['id']),
        };
    }
}

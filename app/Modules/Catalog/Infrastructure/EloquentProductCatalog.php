<?php

namespace App\Modules\Catalog\Infrastructure;

use App\Modules\Catalog\Contracts\ProductCatalog;
use App\Modules\Catalog\Domain\CatalogCategory;
use App\Modules\Catalog\Domain\CatalogPage;
use App\Modules\Catalog\Domain\CatalogProduct;
use App\Modules\Catalog\Domain\CatalogSearch;
use App\Modules\Catalog\Domain\CatalogSort;
use App\Modules\Catalog\Domain\Category;
use App\Modules\Catalog\Domain\Product;
use App\Modules\Catalog\Domain\ProductVariant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;

/**
 * Katalog publik dari tabel Catalog (AD-14, menggantikan FixtureProductCatalog).
 *
 * Produk tampil bila produknya aktif, kategorinya aktif, dan punya minimal satu
 * SKU aktif. Harga kartu adalah harga retail SKU aktif termurah, dihitung di
 * server dalam rupiah integer (AD-10); React hanya memformat.
 */
final class EloquentProductCatalog implements ProductCatalog
{
    public function categories(): array
    {
        $categories = Category::query()
            ->active()
            ->withCount(['products as public_products_count' => fn (Builder $query) => $this->onlyListable($query)])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (Category $category): CatalogCategory => new CatalogCategory(
                id: $category->id,
                name: $category->name,
                slug: $category->slug,
                productCount: (int) $category->getAttribute('public_products_count'),
            ))
            ->all();

        return array_values($categories);
    }

    public function search(CatalogSearch $search): CatalogPage
    {
        $query = Product::query();
        $this->onlyListable($query);
        $query->whereHas('category', fn (Builder $category) => $category->active());

        if ($search->categorySlug !== null) {
            $query->whereHas('category', fn (Builder $category) => $category->where('slug', $search->categorySlug));
        }

        if ($search->size !== null || $search->color !== null || $search->minPrice !== null || $search->maxPrice !== null) {
            // Satu SKU aktif yang sama harus memenuhi semua kriteria atribut/harga.
            $query->whereHas('variants', function (Builder $variant) use ($search): void {
                $variant->active()
                    ->when($search->size !== null, fn (Builder $q) => $q->where('size', $search->size))
                    ->when($search->color !== null, fn (Builder $q) => $q->where('color', $search->color))
                    ->when($search->minPrice !== null, fn (Builder $q) => $q->where('price_retail', '>=', $search->minPrice))
                    ->when($search->maxPrice !== null, fn (Builder $q) => $q->where('price_retail', '<=', $search->maxPrice));
            });
        }

        if ($search->keyword !== null) {
            $pattern = '%'.$this->escapeLike(mb_strtolower($search->keyword)).'%';

            $query->where(function (Builder $match) use ($pattern): void {
                $match->whereRaw("LOWER(products.name) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("LOWER(COALESCE(products.description, '')) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereHas('category', fn (Builder $category) => $category->whereRaw("LOWER(categories.name) LIKE ? ESCAPE '!'", [$pattern]));
            });
        }

        $total = (clone $query)->count();
        $perPage = max(1, $search->perPage);
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $search->page), $lastPage);

        $query->select('products.*')
            ->addSelect(['catalog_price' => ProductVariant::query()
                ->active()
                ->selectRaw('MIN(price_retail)')
                ->whereColumn('product_variants.product_id', 'products.id'),
            ])
            ->with(['category', 'media']);

        $this->applySort($query, $search->sort);

        $items = $query
            ->offset(($page - 1) * $perPage)
            ->limit($perPage)
            ->get()
            ->map(fn (Product $product): CatalogProduct => $this->toCatalogProduct($product))
            ->all();

        return new CatalogPage(
            items: array_values($items),
            total: $total,
            page: $page,
            perPage: $perPage,
        );
    }

    public function attributeOptions(): array
    {
        $variants = ProductVariant::query()
            ->active()
            ->whereHas('product', fn (Builder $product) => $this->onlyListable($product)->whereHas('category', fn (Builder $category) => $category->active()))
            ->get(['size', 'color']);

        $distinct = fn (string $column): array => array_values($variants->pluck($column)
            ->filter(fn ($value): bool => is_string($value) && $value !== '')
            ->unique()->sort(SORT_NATURAL | SORT_FLAG_CASE)->all());

        return ['sizes' => $distinct('size'), 'colors' => $distinct('color')];
    }

    /**
     * Produk aktif yang punya minimal satu SKU aktif.
     *
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    private function onlyListable(Builder $query): Builder
    {
        return $query->active()->whereHas('variants', fn (Builder $variant) => $variant->active());
    }

    /**
     * @param  Builder<Product>  $query
     */
    private function applySort(Builder $query, CatalogSort $sort): void
    {
        match ($sort) {
            CatalogSort::Newest => $query->orderByDesc('products.id'),
            CatalogSort::PriceAsc => $query->orderBy('catalog_price')->orderBy('products.id'),
            CatalogSort::PriceDesc => $query->orderByDesc('catalog_price')->orderByDesc('products.id'),
            CatalogSort::NameAsc => $query->orderByRaw('LOWER(products.name) asc')->orderBy('products.id'),
            CatalogSort::NameDesc => $query->orderByRaw('LOWER(products.name) desc')->orderBy('products.id'),
        };
    }

    private function toCatalogProduct(Product $product): CatalogProduct
    {
        $media = $product->media->first();

        return new CatalogProduct(
            id: $product->id,
            name: $product->name,
            slug: $product->slug,
            description: $product->description,
            categoryId: $product->category_id,
            categoryName: $product->category->name,
            categorySlug: $product->category->slug,
            price: (int) $product->getAttribute('catalog_price'),
            imageUrl: $media === null ? null : Storage::disk('public')->url($media->path),
        );
    }

    private function escapeLike(string $value): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $value);
    }
}

<?php

namespace App\Modules\Catalog\Infrastructure;

use App\Modules\Catalog\Contracts\ProductCategories;
use App\Modules\Catalog\Domain\Product;

/** Pemetaan produk aktif ke kategori dari tabel Catalog (hanya baca). */
final class EloquentProductCategories implements ProductCategories
{
    public function forProducts(array $productIds): array
    {
        if ($productIds === []) {
            return [];
        }

        /** @var array<int, int> $map */
        $map = Product::query()
            ->whereKey($productIds)
            ->whereNotNull('category_id')
            ->pluck('category_id', 'id')
            ->map(static fn (mixed $categoryId): int => (int) $categoryId)
            ->all();

        return $map;
    }
}

<?php

namespace App\Modules\Catalog\Infrastructure;

use App\Modules\Catalog\Contracts\PromotionTargetCatalog;
use App\Modules\Catalog\Domain\Category;
use App\Modules\Catalog\Domain\Product;

final class EloquentPromotionTargetCatalog implements PromotionTargetCatalog
{
    public function productExists(int $productId): bool
    {
        return Product::query()->whereKey($productId)->exists();
    }

    public function categoryExists(int $categoryId): bool
    {
        return Category::query()->whereKey($categoryId)->exists();
    }

    public function activeProductOptions(): array
    {
        return array_values(
            Product::query()
                ->active()
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn (Product $product): array => [
                    'id' => $product->id,
                    'name' => $product->name,
                ])
                ->all(),
        );
    }

    public function activeCategoryOptions(): array
    {
        return array_values(
            Category::query()
                ->active()
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn (Category $category): array => [
                    'id' => $category->id,
                    'name' => $category->name,
                ])
                ->all(),
        );
    }
}

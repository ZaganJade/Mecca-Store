<?php

namespace App\Modules\Catalog\Infrastructure;

use App\Modules\Catalog\Contracts\SkuCatalog;
use App\Modules\Catalog\Domain\ProductVariant;
use App\Modules\Catalog\Domain\SkuSnapshot;
use Illuminate\Support\Facades\Storage;

final class EloquentSkuCatalog implements SkuCatalog
{
    public function find(int $variantId): ?SkuSnapshot
    {
        return $this->findMany([$variantId])[$variantId] ?? null;
    }

    public function findMany(array $variantIds): array
    {
        if ($variantIds === []) {
            return [];
        }

        $variants = ProductVariant::query()->active()
            ->whereKey($variantIds)
            ->whereHas('product', fn ($query) => $query->active())
            ->with('product.media')
            ->get();

        $snapshots = [];
        foreach ($variants as $variant) {
            $product = $variant->product;
            $media = $product->media->first();
            $snapshots[$variant->id] = new SkuSnapshot(
                variantId: $variant->id,
                sku: $variant->sku,
                productName: $product->name,
                productSlug: $product->slug,
                size: $variant->size,
                color: $variant->color,
                price: $variant->price_retail,
                imageUrl: $media === null ? null : Storage::disk('public')->url($media->path),
            );
        }

        return $snapshots;
    }
}

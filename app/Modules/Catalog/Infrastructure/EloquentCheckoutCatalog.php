<?php

namespace App\Modules\Catalog\Infrastructure;

use App\Modules\Catalog\Contracts\CheckoutCatalog;
use App\Modules\Catalog\Contracts\CheckoutSku;
use App\Modules\Catalog\Domain\Product;
use App\Modules\Catalog\Domain\ProductVariant;
use Illuminate\Support\Facades\DB;

final class EloquentCheckoutCatalog implements CheckoutCatalog
{
    public function findMany(array $variantIds): array
    {
        $query = ProductVariant::query()->whereKey($variantIds)->active()->orderBy('id');
        if (DB::transactionLevel() > 0) {
            $query->lockForUpdate();
        }
        $variants = $query->get();
        $products = Product::query()->whereKey($variants->pluck('product_id'))->active()->orderBy('id');
        if (DB::transactionLevel() > 0) {
            $products->lockForUpdate();
        }
        $products = $products->get()->keyBy('id');
        $result = [];
        foreach ($variants as $variant) {
            $product = $products->get($variant->product_id);
            if ($product === null) {
                continue;
            }
            $label = implode(' / ', array_filter([$variant->size, $variant->color]));
            $result[$variant->id] = new CheckoutSku(
                $variant->id, $product->id, $variant->sku, $product->name,
                $label === '' ? null : $label, $variant->price_retail, $variant->weight_gram,
                (bool) $product->getAttribute('cod_eligible'),
            );
        }

        return $result;
    }
}

<?php

namespace Tests\Support;

use App\Modules\Catalog\Domain\CatalogStatus;
use App\Modules\Catalog\Domain\Product;
use App\Modules\Catalog\Domain\ProductVariant;
use App\Modules\Inventory\Domain\StockBalance;

final class CartCatalogFixtures
{
    public static function seed(): void
    {
        $product = Product::factory()->create(['name' => 'Dress Batik Parang']);

        foreach ([1 => ['DBP-MAROON-M', 289_000], 3 => ['DBP-ALT-S', 149_000], 6 => ['DBP-ARCHIVE-S', 2_000]] as $id => [$sku, $price]) {
            $variant = ProductVariant::factory()->for($product)->create([
                'id' => $id,
                'sku' => $sku,
                'price_retail' => $price,
                'status' => $id === 6 ? CatalogStatus::Inactive : CatalogStatus::Active,
            ]);
            StockBalance::factory()->for($variant, 'variant')->create(['on_hand' => 30, 'reserved' => 0]);
        }
    }
}

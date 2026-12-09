<?php

use App\Modules\Catalog\Contracts\SkuCatalog;
use App\Modules\Catalog\Domain\CatalogStatus;
use App\Modules\Catalog\Domain\ProductVariant;
use App\Modules\Checkout\Domain\Cart;
use App\Modules\Checkout\Domain\CartItem;
use Illuminate\Support\Facades\DB;

it('reads current retail price and availability from the catalog database', function () {
    $variant = ProductVariant::factory()->create([
        'price_retail' => 195_000,
        'status' => CatalogStatus::Active,
    ]);
    $catalog = app(SkuCatalog::class);

    expect($catalog->find($variant->id)?->price)->toBe(195_000);

    $variant->update(['price_retail' => 210_000]);

    expect($catalog->findMany([$variant->id])[$variant->id]->price)->toBe(210_000);

    $variant->update(['status' => CatalogStatus::Inactive]);

    expect($catalog->find($variant->id))->toBeNull();
});

it('preserves SKU labels for carts created before the snapshot migration', function () {
    $migration = require database_path('migrations/2026_12_03_000203_checkout_add_snapshot_columns_to_cart_items_table.php');
    $migration->down();

    $variant = ProductVariant::factory()->inactive()->create();
    $cart = Cart::factory()->create();
    $itemId = DB::table('cart_items')->insertGetId([
        'cart_id' => $cart->id,
        'product_variant_id' => $variant->id,
        'qty' => 1,
        'unit_price' => 175_000,
    ]);

    $migration->up();

    $item = CartItem::query()->findOrFail($itemId);
    expect($item->sku)->toBe($variant->sku)
        ->and($item->product_name)->toBe($variant->product->name)
        ->and($item->unit_price)->toBe(175_000);
});

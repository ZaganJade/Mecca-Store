<?php

use App\Models\User;
use App\Modules\Catalog\Domain\CatalogStatus;
use App\Modules\Catalog\Domain\Product;
use App\Modules\Catalog\Domain\ProductMedia;
use App\Modules\Catalog\Domain\ProductVariant;
use App\Modules\Inventory\Contracts\StockAvailability;
use App\Modules\Inventory\Domain\StockBalance;
use App\Modules\Pricing\Contracts\AgentPriceQuote;
use Inertia\Testing\AssertableInertia as Assert;

// Story 2.4 — Detail Produk, Varian, dan Ketersediaan (AC-2.4, AC-2.5, AC-2.6)

function productWithVariants(): Product
{
    $product = Product::factory()->create(['name' => 'Linen Trench Coat', 'description' => '100% linen Jepang']);
    ProductMedia::factory()->for($product)->create(['sort_order' => 1]);

    $moss = ProductVariant::factory()->for($product)->create([
        'sku' => 'LTC-MOSS-M', 'size' => 'M', 'color' => 'Moss', 'weight_gram' => 800, 'price_retail' => 1_480_000,
    ]);
    $sand = ProductVariant::factory()->for($product)->create([
        'sku' => 'LTC-SAND-L', 'size' => 'L', 'color' => 'Sand', 'weight_gram' => 850, 'price_retail' => 1_520_000,
    ]);

    StockBalance::factory()->create(['product_variant_id' => $moss->id, 'on_hand' => 8, 'reserved' => 0]);
    StockBalance::factory()->create(['product_variant_id' => $sand->id, 'on_hand' => 3, 'reserved' => 3]);

    return $product;
}

it('AC-2.4 shows name, media, description, price and variant options', function () {
    $product = productWithVariants();

    $this->get(route('products.show', $product->slug))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('storefront/catalog/product')
            ->where('product.name', 'Linen Trench Coat')
            ->where('product.description', '100% linen Jepang')
            ->has('media', 1)
            ->has('variants', 2)
            ->where('variants.0.sku', 'LTC-MOSS-M')
            ->where('variants.0.size', 'M')
            ->where('variants.0.color', 'Moss')
            ->where('variants.0.price', 1_480_000)
            ->where('variants.0.weight_gram', 800)
            ->where('variants.0.available', 8)
            ->where('variants.1.price', 1_520_000)
            ->where('variants.1.weight_gram', 850)
        );
});

it('AC-2.4 hides inactive products and inactive variants', function () {
    $product = productWithVariants();
    ProductVariant::factory()->for($product)->create(['status' => CatalogStatus::Inactive]);

    $this->get(route('products.show', $product->slug))
        ->assertInertia(fn (Assert $page) => $page->has('variants', 2));

    $hidden = Product::factory()->create(['status' => CatalogStatus::Inactive]);
    $this->get(route('products.show', $hidden->slug))->assertNotFound();
});

it('AC-2.5 marks variants without available stock as sold out and defaults to one that is in stock', function () {
    $product = productWithVariants();

    $this->get(route('products.show', $product->slug))
        ->assertInertia(fn (Assert $page) => $page
            ->where('variants.0.sold_out', false)
            ->where('variants.1.sold_out', true)
            ->where('variants.1.available', 0)
            ->where('default_variant_id', $product->variants()->where('sku', 'LTC-MOSS-M')->value('id'))
            ->where('product.sold_out', false)
        );
});

it('AC-2.5 treats a SKU without a stock balance as sold out', function () {
    $variant = ProductVariant::factory()->create();

    expect(app(StockAvailability::class)->available($variant->id))->toBe(0);

    $this->get(route('products.show', $variant->product->slug))
        ->assertInertia(fn (Assert $page) => $page
            ->where('variants.0.sold_out', true)
            ->where('product.sold_out', true)
        );
});

it('AC-2.5 never reports negative availability', function () {
    $balance = StockBalance::factory()->create(['on_hand' => 2, 'reserved' => 5]);

    expect(app(StockAvailability::class)->available($balance->product_variant_id))->toBe(0);
});

it('AC-2.6 never sends agent prices to visitors or regular customers', function () {
    $product = productWithVariants();

    $this->get(route('products.show', $product->slug))
        ->assertInertia(fn (Assert $page) => $page->missing('variants.0.agent_price'));

    $this->actingAs(User::factory()->create())
        ->get(route('products.show', $product->slug))
        ->assertInertia(fn (Assert $page) => $page->missing('variants.0.agent_price'));

    $this->actingAs(User::factory()->agent()->create())
        ->get(route('products.show', $product->slug))
        ->assertInertia(fn (Assert $page) => $page->missing('variants.0.agent_price'));
});

it('AC-2.6 shows the agent price only when the pricing contract allows the viewer', function () {
    $product = productWithVariants();
    $agent = User::factory()->agent()->create();

    app()->instance(AgentPriceQuote::class, new class($agent->id) implements AgentPriceQuote
    {
        public function __construct(private int $activeAgentId) {}

        public function forViewer(array $skuIds, ?User $viewer): array
        {
            return array_fill_keys($skuIds, $viewer?->id === $this->activeAgentId ? 1_298_000 : null);
        }
    });

    $this->actingAs($agent)
        ->get(route('products.show', $product->slug))
        ->assertInertia(fn (Assert $page) => $page->where('variants.0.agent_price', 1_298_000));

    $this->actingAs(User::factory()->create())
        ->get(route('products.show', $product->slug))
        ->assertInertia(fn (Assert $page) => $page->missing('variants.0.agent_price'));
});

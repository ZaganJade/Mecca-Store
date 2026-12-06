<?php

use App\Modules\Catalog\Contracts\SkuCatalog;
use App\Modules\Catalog\Domain\SkuSnapshot;
use App\Modules\Checkout\Domain\Cart;
use App\Modules\Checkout\Domain\CartItem;
use App\Modules\Inventory\Contracts\StockAvailability;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\CartCatalogFixtures;

beforeEach(fn () => CartCatalogFixtures::seed());

// Story 3.2 — Validasi Cart terhadap Stok dan Harga (AC-3.4, AC-3.5, AC-3.7, AC-3.8)

final class Story32FixedStock implements StockAvailability
{
    /**
     * @param  array<int, int>  $levels
     */
    public function __construct(public array $levels) {}

    public function available(int $skuId): int
    {
        return max(0, $this->levels[$skuId] ?? 0);
    }

    public function availableMany(array $skuIds): array
    {
        $result = [];

        foreach ($skuIds as $skuId) {
            $result[$skuId] = $this->available($skuId);
        }

        return $result;
    }
}

final class Story32EmptySkuCatalog implements SkuCatalog
{
    public function find(int $variantId): ?SkuSnapshot
    {
        return null;
    }

    public function findMany(array $variantIds): array
    {
        return [];
    }
}

function story32GuestCart(): Cart
{
    return Cart::factory()->create();
}

it('AC-3.4 membatasi qty tambah ke stok tersedia dan menjelaskannya', function () {
    $this->app->instance(StockAvailability::class, new Story32FixedStock([1 => 2]));

    $response = $this->post('/cart/items', [
        'product_variant_id' => 1,
        'quantity' => 5,
    ]);

    $response->assertRedirect('/cart')->assertSessionHas('status');

    expect(session('status'))
        ->toContain('2')
        ->toContain('stok tersedia');

    $item = CartItem::query()->sole();

    expect($item->qty)->toBe(2)
        ->and($item->unit_price)->toBe(289_000);

    $this->get('/cart')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('storefront/cart/index')
            ->where('cart.lines.0.qty', 2)
            ->where('cart.lines.0.stock_available', 2)
            ->where('cart.lines.0.in_stock', true)
            ->where('cart.lines.0.over_stock', false)
            ->where('cart.subtotal', 578_000)
        );
});

it('AC-3.4 menolak SKU yang stoknya habis tanpa membuat baris cart', function () {
    $this->app->instance(StockAvailability::class, new Story32FixedStock([1 => 0]));

    $response = $this->post('/cart/items', [
        'product_variant_id' => 1,
        'quantity' => 1,
    ]);

    $response->assertSessionHasErrors([
        'quantity' => 'Stok produk ini sedang habis.',
    ]);

    expect(CartItem::query()->count())->toBe(0);
});

it('AC-3.4 membatasi perubahan qty ke stok tersedia', function () {
    $this->app->instance(StockAvailability::class, new Story32FixedStock([1 => 4]));

    $this->post('/cart/items', [
        'product_variant_id' => 1,
        'quantity' => 2,
    ]);

    $item = CartItem::query()->sole();

    $this->patch("/cart/items/{$item->id}", ['quantity' => 10])
        ->assertRedirect('/cart')
        ->assertSessionHas('status');

    expect(session('status'))
        ->toContain('4')
        ->toContain('stok tersedia')
        ->and($item->fresh()->qty)->toBe(4);

    $this->get('/cart')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('cart.lines.0.qty', 4)
            ->where('cart.subtotal', 1_156_000)
        );
});

it('AC-3.4 menurunkan qty saat stok berkurang ketika cart dibuka kembali', function () {
    $cart = story32GuestCart();
    $item = CartItem::factory()->for($cart)->create(['qty' => 5]);

    $this->app->instance(StockAvailability::class, new Story32FixedStock([1 => 2]));
    $this->withSession(['cart_token' => $cart->guest_token]);

    $this->get('/cart')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('cart.adjustments', 1)
            ->where('cart.adjustments.0.line_id', $item->id)
            ->where('cart.adjustments.0.previous_qty', 5)
            ->where('cart.adjustments.0.new_qty', 2)
            ->where('cart.lines.0.qty', 2)
            ->where('cart.lines.0.stock_available', 2)
            ->where('cart.subtotal', 578_000)
        );

    expect($item->fresh()->qty)->toBe(2);
});

it('AC-3.5 menampilkan harga baru dan snapshot lama saat cart dibuka kembali', function () {
    $cart = story32GuestCart();
    CartItem::factory()->for($cart)->create(['unit_price' => 250_000]);

    $this->withSession(['cart_token' => $cart->guest_token]);

    $this->get('/cart')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('cart.lines.0.price_changed', true)
            ->where('cart.lines.0.unit_price', 250_000)
            ->where('cart.lines.0.current_unit_price', 289_000)
            ->where('cart.lines.0.subtotal', 289_000)
            ->where('cart.has_price_changes', true)
            ->where('cart.subtotal', 289_000)
        );
});

it('AC-3.5 menandai produk nonaktif dan tetap menampilkan nama snapshot', function () {
    $cart = story32GuestCart();
    CartItem::factory()->for($cart)->create([
        'product_variant_id' => 6,
        'sku' => 'BAR-ARSIP-S',
        'product_name' => 'Blouse Arsip Musim Lalu',
        'variant_label' => 'S / Abu',
        'unit_price' => 2_000,
    ]);

    $this->app->instance(SkuCatalog::class, new Story32EmptySkuCatalog);
    $this->withSession(['cart_token' => $cart->guest_token]);

    $this->get('/cart')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('cart.lines.0.available', false)
            ->where('cart.lines.0.in_stock', false)
            ->where('cart.lines.0.name', 'Blouse Arsip Musim Lalu')
            ->where('cart.lines.0.sku', 'BAR-ARSIP-S')
            ->where('cart.lines.0.variant_label', 'S / Abu')
            ->where('cart.has_unavailable_items', true)
        );
});

it('AC-3.7 cart tidak mengurangi stok secara permanen', function () {
    $stock = new Story32FixedStock([1 => 6]);

    $this->app->instance(StockAvailability::class, $stock);

    $this->post('/cart/items', [
        'product_variant_id' => 1,
        'quantity' => 2,
    ]);

    $item = CartItem::query()->sole();

    $this->patch("/cart/items/{$item->id}", ['quantity' => 3]);
    $this->get('/cart')->assertOk();
    $this->delete("/cart/items/{$item->id}")->assertRedirect('/cart');

    expect($stock->levels)->toBe([1 => 6])
        ->and(CartItem::query()->count())->toBe(0);
});

it('AC-3.8 menyediakan slot promo kosong sampai modul Promotion tersedia', function () {
    $this->post('/cart/items', [
        'product_variant_id' => 1,
        'quantity' => 1,
    ]);

    $this->get('/cart')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('cart.promotion', null)
            ->has('cart.adjustments', 0)
        );
});

it('menolak perubahan qty SKU nonaktif meski stok masih tersedia', function () {
    $cart = story32GuestCart();
    $item = CartItem::factory()->for($cart)->create(['qty' => 1]);

    $this->app->instance(SkuCatalog::class, new Story32EmptySkuCatalog);
    $this->app->instance(StockAvailability::class, new Story32FixedStock([$item->product_variant_id => 10]));
    $this->withSession(['cart_token' => $cart->guest_token]);

    $this->patch("/cart/items/{$item->id}", ['quantity' => 5])
        ->assertSessionHasErrors('quantity');

    expect($item->fresh()->qty)->toBe(1);
});

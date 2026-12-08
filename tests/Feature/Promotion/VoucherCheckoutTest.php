<?php

use App\Models\User;
use App\Modules\Administration\Contracts\Settings;
use App\Modules\Catalog\Domain\Category;
use App\Modules\Catalog\Domain\Product;
use App\Modules\Catalog\Domain\ProductVariant;
use App\Modules\Checkout\Actions\AddItemToCart;
use App\Modules\Checkout\Domain\Cart;
use App\Modules\Customer\Domain\AgentProfile;
use App\Modules\Inventory\Domain\StockBalance;
use App\Modules\Order\Domain\Order;
use App\Modules\Promotion\Contracts\VoucherRedemptions;
use App\Modules\Promotion\Domain\Voucher;
use App\Modules\Promotion\Domain\VoucherRedemption;
use Database\Seeders\AgentLevelSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\CheckoutFixtures;

// Story 13.2 — Validasi Voucher di Checkout (AC-13.2, AC-13.3) + AC-3.8

beforeEach(function () {
    $this->seed([SettingsSeeder::class, AgentLevelSeeder::class]);
    $this->withoutVite();
    Http::preventStrayRequests();
});

function v132Variant(int $price = 100_000, ?Product $product = null, int $quantity = 1): ProductVariant
{
    $product ??= Product::factory()->create();
    $variant = ProductVariant::factory()->create([
        'product_id' => $product->id,
        'price_retail' => $price,
        'weight_gram' => 1001,
    ]);
    StockBalance::factory()->create(['product_variant_id' => $variant->id, 'on_hand' => 100]);

    return $variant;
}

/**
 * @param  list<ProductVariant>  $variants
 */
function v132Cart($test, array $variants, ?User $user = null, int $quantity = 1): Cart
{
    if ($user !== null) {
        $test->actingAs($user);
        $cart = Cart::query()->create(['user_id' => $user->id]);
    } else {
        $test->withSession(['cart_token' => 'v132-cart']);
        $cart = Cart::query()->create(['guest_token' => 'v132-cart']);
    }

    foreach ($variants as $variant) {
        app(AddItemToCart::class)->handle($cart, $variant->id, $quantity);
    }

    return $cart;
}

/**
 * @param  list<string>  $codes
 */
function v132Review($test, array $codes = [], string $payment = 'online'): string
{
    $test->post(route('checkout.address'), CheckoutFixtures::address())
        ->assertRedirect(route('checkout.show'))
        ->assertSessionHasNoErrors();

    $test->post(route('checkout.shipping'), [
        'courier' => 'MOCK-REG',
        'service' => 'REG',
        'payment_method' => $payment,
        'voucher_codes' => $codes,
    ])->assertRedirect(route('checkout.show'))->assertSessionHasNoErrors();

    return (string) session('checkout.token');
}

function v132ShippingFee(): int
{
    return 2 * app(Settings::class)->get('shipping.mock_rates')['same_area_per_kg'];
}

it('AC-13.3 menerapkan voucher diskon item dan mencatat redemption', function () {
    $variant = v132Variant(100_000);
    v132Cart($this, [$variant]);

    $voucher = Voucher::factory()->create([
        'code' => 'ITEM30',
        'value' => 30_000,
        'total_quota' => 5,
    ]);

    $token = v132Review($this, ['item30']);
    $fee = v132ShippingFee();

    $this->get(route('checkout.show'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('storefront/checkout/index')
        ->where('step', 'review')
        ->where('preview.discount_total', 30_000)
        ->where('preview.voucher_codes', ['ITEM30'])
        ->where('preview.lines.0.discount_amount', 30_000)
        ->where('preview.total', 70_000 + $fee));

    $this->post(route('checkout.orders'), ['confirmed' => true, 'idempotency_key' => $token])
        ->assertRedirect();

    $order = Order::query()->sole();

    expect($order->discount_total)->toBe(30_000)
        ->and($order->shipping_fee)->toBe($fee)
        ->and($order->total)->toBe(70_000 + $fee)
        ->and($order->getAttribute('voucher_codes'))->toBe(['ITEM30']);

    $this->assertDatabaseHas('order_items', [
        'order_id' => $order->id,
        'discount_amount' => 30_000,
        'line_total' => 70_000,
    ]);

    $redemption = VoucherRedemption::query()->sole();

    expect($redemption->voucher_id)->toBe($voucher->id)
        ->and($redemption->order_id)->toBe($order->id)
        ->and($redemption->amount)->toBe(30_000)
        ->and($redemption->redeemer_key)->toStartWith('mail:');
});

it('AC-13.2 mengizinkan satu voucher item dan satu subsidi ongkir, menolak stacking berlebih', function () {
    $variant = v132Variant(100_000);
    v132Cart($this, [$variant]);

    Voucher::factory()->create(['code' => 'ITEM30', 'value' => 30_000]);
    Voucher::factory()->freeShipping()->create(['code' => 'SHIP20', 'value' => 20_000]);

    $token = v132Review($this, ['ITEM30', 'SHIP20']);

    $this->get(route('checkout.show'))->assertInertia(fn (Assert $page) => $page
        ->where('preview.discount_total', 30_000)
        ->where('preview.shipping_fee', 0)
        ->where('preview.total', 70_000)
        ->where('preview.voucher_codes', ['ITEM30', 'SHIP20']));

    $this->post(route('checkout.orders'), ['confirmed' => true, 'idempotency_key' => $token])
        ->assertRedirect();

    expect(Order::query()->sole()->total)->toBe(70_000)
        ->and(VoucherRedemption::query()->count())->toBe(2);
});

it('AC-13.2 menolak dua voucher dengan jenis yang sama dan kode ganda', function () {
    $variant = v132Variant(100_000);
    v132Cart($this, [$variant]);

    Voucher::factory()->create(['code' => 'ITEM30', 'value' => 30_000]);
    Voucher::factory()->create(['code' => 'ITEM10', 'value' => 10_000]);
    Voucher::factory()->freeShipping()->create(['code' => 'SHIP20', 'value' => 20_000]);
    Voucher::factory()->freeShipping()->create(['code' => 'SHIP10', 'value' => 10_000]);

    $this->post(route('checkout.address'), CheckoutFixtures::address())->assertRedirect();

    foreach ([
        ['ITEM30', 'ITEM10'],
        ['SHIP20', 'SHIP10'],
    ] as $codes) {
        $this->post(route('checkout.shipping'), [
            'courier' => 'MOCK-REG', 'service' => 'REG', 'payment_method' => 'online',
            'voucher_codes' => $codes,
        ])->assertRedirect()->assertSessionHasErrors('voucher_code');
    }

    $this->assertDatabaseCount('orders', 0);
    $this->assertDatabaseCount('voucher_redemptions', 0);
});

it('AC-13.3 menolak voucher tidak aktif, di luar periode, minimum belanja, dan target tidak cocok', function () {
    $category = Category::factory()->create();
    $product = Product::factory()->create(['category_id' => $category->id]);
    $variant = v132Variant(100_000, $product);
    v132Cart($this, [$variant]);

    Voucher::factory()->inactive()->create(['code' => 'INACTIVE']);
    Voucher::factory()->create(['code' => 'FUTURE', 'starts_at' => now()->addWeek(), 'ends_at' => now()->addMonth()]);
    Voucher::factory()->create(['code' => 'EXPIRED', 'starts_at' => now()->subMonth(), 'ends_at' => now()->subWeek()]);
    Voucher::factory()->create(['code' => 'MINSPEND', 'min_spend' => 500_000]);

    $otherProduct = Product::factory()->create();
    $mismatch = Voucher::factory()->create(['code' => 'OTHERPRODUCT']);
    $mismatch->targets()->create(['target_type' => 'product', 'target_id' => $otherProduct->id]);

    $otherCategory = Category::factory()->create();
    $mismatchCategory = Voucher::factory()->create(['code' => 'OTHERCATEGORY']);
    $mismatchCategory->targets()->create(['target_type' => 'category', 'target_id' => $otherCategory->id]);

    $this->post(route('checkout.address'), CheckoutFixtures::address())->assertRedirect();

    foreach (['UNKNOWN', 'INACTIVE', 'FUTURE', 'EXPIRED', 'MINSPEND', 'OTHERPRODUCT', 'OTHERCATEGORY'] as $code) {
        $this->post(route('checkout.shipping'), [
            'courier' => 'MOCK-REG', 'service' => 'REG', 'payment_method' => 'online',
            'voucher_codes' => [$code],
        ])->assertRedirect()->assertSessionHasErrors('voucher_code');
    }

    $this->assertDatabaseCount('orders', 0);
});

it('AC-13.3 menerima target produk dan kategori yang cocok', function (string $targetType) {
    $category = Category::factory()->create();
    $product = Product::factory()->create(['category_id' => $category->id]);
    $variant = v132Variant(100_000, $product);
    v132Cart($this, [$variant]);

    $voucher = Voucher::factory()->create(['code' => 'MATCH', 'value' => 25_000]);
    $voucher->targets()->create([
        'target_type' => $targetType,
        'target_id' => $targetType === 'product' ? $product->id : $category->id,
    ]);

    $token = v132Review($this, ['MATCH']);

    $this->post(route('checkout.orders'), ['confirmed' => true, 'idempotency_key' => $token])
        ->assertRedirect();

    expect(Order::query()->sole()->discount_total)->toBe(25_000);
})->with(['product', 'category']);

it('AC-13.3 menolak voucher yang kuota totalnya sudah habis', function () {
    $variant = v132Variant(100_000);
    v132Cart($this, [$variant]);

    $voucher = Voucher::factory()->create(['code' => 'FULL', 'total_quota' => 1]);
    VoucherRedemption::query()->create([
        'voucher_id' => $voucher->id,
        'order_id' => Order::factory()->create()->id,
        'redeemer_key' => 'mail:'.hash('sha256', 'lain@example.test'),
        'amount' => 10_000,
    ]);

    $this->post(route('checkout.address'), CheckoutFixtures::address())->assertRedirect();
    $this->post(route('checkout.shipping'), [
        'courier' => 'MOCK-REG', 'service' => 'REG', 'payment_method' => 'online',
        'voucher_codes' => ['FULL'],
    ])->assertRedirect()->assertSessionHasErrors('voucher_code');
});

it('AC-13.3 menolak voucher yang kuota per penggunanya sudah habis', function () {
    $user = User::factory()->create();
    $variant = v132Variant(100_000);
    v132Cart($this, [$variant], $user);

    $voucher = Voucher::factory()->create([
        'code' => 'PERUSER',
        'total_quota' => 10,
        'per_user_quota' => 1,
    ]);
    VoucherRedemption::query()->create([
        'voucher_id' => $voucher->id,
        'order_id' => Order::factory()->create()->id,
        'redeemer_key' => 'cust:'.$user->id,
        'amount' => 10_000,
    ]);

    $this->post(route('checkout.address'), CheckoutFixtures::address())->assertRedirect();
    $this->post(route('checkout.shipping'), [
        'courier' => 'MOCK-REG', 'service' => 'REG', 'payment_method' => 'online',
        'voucher_codes' => ['PERUSER'],
    ])->assertRedirect()->assertSessionHasErrors('voucher_code');
});

it('AC-13.3 mengalokasikan diskon proporsional dan sisa pembulatan ke item bernilai terbesar', function () {
    $first = v132Variant(100_000);
    $second = v132Variant(50_000);
    v132Cart($this, [$first, $second]);

    Voucher::factory()->create(['code' => 'SPLIT', 'value' => 30_000]);

    v132Review($this, ['SPLIT']);

    $this->get(route('checkout.show'))->assertInertia(fn (Assert $page) => $page
        ->where('preview.discount_total', 30_000)
        ->where('preview.lines.0.discount_amount', 20_000)
        ->where('preview.lines.1.discount_amount', 10_000));
});

it('AC-13.3 membulatkan sisa satu rupiah ke item bernilai terbesar', function () {
    $variants = [v132Variant(10_000), v132Variant(10_000), v132Variant(10_000)];
    v132Cart($this, $variants);

    Voucher::factory()->create(['code' => 'ROUND', 'value' => 10_000]);

    v132Review($this, ['ROUND']);

    $this->get(route('checkout.show'))->assertInertia(fn (Assert $page) => $page
        ->where('preview.discount_total', 10_000)
        ->where('preview.lines.0.discount_amount', 3_334)
        ->where('preview.lines.1.discount_amount', 3_333)
        ->where('preview.lines.2.discount_amount', 3_333));
});

it('AC-13.3 menolak voucher retail pada pesanan dengan harga agen', function () {
    $level = app(Settings::class)->get('agent.levels')[0];
    $user = User::factory()->agent()->create();
    $variant = v132Variant(100_000);
    v132Cart($this, [$variant], $user, $level['min_order_qty']);
    AgentProfile::factory()->active($level['code'], $level['min_order_qty'])->create(['user_id' => $user->id]);

    Voucher::factory()->create(['code' => 'ITEM30', 'value' => 30_000]);

    $this->post(route('checkout.address'), CheckoutFixtures::address())->assertRedirect();
    $this->post(route('checkout.shipping'), [
        'courier' => 'MOCK-REG', 'service' => 'REG', 'payment_method' => 'online',
        'voucher_codes' => ['ITEM30'],
    ])->assertRedirect()->assertSessionHasErrors('voucher_code');
});

it('AC-13.3 memvalidasi ulang kuota saat submit sehingga order tidak dibuat', function () {
    $variant = v132Variant(100_000);
    v132Cart($this, [$variant]);

    $voucher = Voucher::factory()->create(['code' => 'LAST', 'total_quota' => 1]);
    $token = v132Review($this, ['LAST']);

    // Kompetitor menghabiskan kuota setelah pelanggan menyetujui ringkasan.
    VoucherRedemption::query()->create([
        'voucher_id' => $voucher->id,
        'order_id' => Order::factory()->create()->id,
        'redeemer_key' => 'mail:'.hash('sha256', 'kompetitor@example.test'),
        'amount' => 30_000,
    ]);

    $this->post(route('checkout.orders'), ['confirmed' => true, 'idempotency_key' => $token])
        ->assertRedirect(route('checkout.show'))
        ->assertSessionHasErrors('voucher_code');

    // Hanya order kompetitor yang ada; order pelanggan batal seluruhnya.
    $this->assertDatabaseCount('orders', 1);
    $this->assertDatabaseCount('voucher_redemptions', 1);
    $this->assertDatabaseCount('stock_reservations', 0);
});

it('AC-13.3 menolak redemption melebihi kuota pada lapisan atomic', function () {
    $voucher = Voucher::factory()->create(['code' => 'ONEONLY', 'total_quota' => 1]);
    $service = app(VoucherRedemptions::class);

    $service->reserve(Order::factory()->create()->id, ['ONEONLY'], 10_000, 0, null, 'satu@example.test');

    expect(fn () => $service->reserve(
        Order::factory()->create()->id,
        ['ONEONLY'],
        10_000,
        0,
        null,
        'dua@example.test',
    ))->toThrow(ValidationException::class);

    expect(VoucherRedemption::query()->count())->toBe(1)
        ->and(VoucherRedemption::query()->sole()->voucher_id)->toBe($voucher->id);
});

it('AC-13.3 menegakkan kuota per pengguna pada lapisan atomic', function () {
    $voucher = Voucher::factory()->create([
        'code' => 'PERUSER',
        'total_quota' => 10,
        'per_user_quota' => 1,
    ]);
    $service = app(VoucherRedemptions::class);

    $service->reserve(Order::factory()->create()->id, ['PERUSER'], 10_000, 0, null, 'sama@example.test');

    expect(fn () => $service->reserve(
        Order::factory()->create()->id,
        ['PERUSER'],
        10_000,
        0,
        null,
        'sama@example.test',
    ))->toThrow(ValidationException::class);

    // Pengguna lain masih boleh memakai voucher yang sama.
    $service->reserve(Order::factory()->create()->id, ['PERUSER'], 10_000, 0, null, 'beda@example.test');

    expect(VoucherRedemption::query()->where('voucher_id', $voucher->id)->count())->toBe(2);
});

it('AC-3.8 menampilkan indikasi promo di cart hanya untuk voucher relevan', function () {
    $category = Category::factory()->create();
    $product = Product::factory()->create(['category_id' => $category->id]);
    $variant = v132Variant(100_000, $product);
    v132Cart($this, [$variant]);

    $this->get('/cart')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('cart.promotion', null));

    // Target kategori lain: tidak relevan.
    $otherCategory = Category::factory()->create();
    $other = Voucher::factory()->create(['code' => 'OTHER', 'min_spend' => 0]);
    $other->targets()->create(['target_type' => 'category', 'target_id' => $otherCategory->id]);

    $this->get('/cart')->assertInertia(fn (Assert $page) => $page
        ->where('cart.promotion', null));

    // Target kategori cart: relevan.
    $other->targets()->delete();
    $other->targets()->create(['target_type' => 'category', 'target_id' => $category->id]);

    $this->get('/cart')->assertInertia(fn (Assert $page) => $page
        ->where('cart.promotion.label', '1 voucher bisa dipakai'));

    // Minimum belanja tidak terpenuhi: tidak relevan.
    $other->forceFill(['min_spend' => 500_000])->save();

    $this->get('/cart')->assertInertia(fn (Assert $page) => $page
        ->where('cart.promotion', null));
});

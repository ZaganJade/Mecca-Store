<?php

use App\Models\User;
use App\Modules\Administration\Contracts\Settings;
use App\Modules\Catalog\Domain\ProductVariant;
use App\Modules\Checkout\Actions\AddItemToCart;
use App\Modules\Checkout\Domain\Cart;
use App\Modules\Customer\Domain\CustomerAddress;
use App\Modules\Inventory\Domain\StockBalance;
use Database\Seeders\SettingsSeeder;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

function checkoutAddressData(): array
{
    return [
        'customer_email' => 'fixture@example.test', 'recipient_name' => 'Fixture',
        'phone' => '081200000000', 'address_line' => 'Alamat fixture', 'city' => 'Fixture',
        'province' => 'Fixture', 'postal_code' => '00000',
        'area_code' => app(Settings::class)->get('shipping.origin_area'),
    ];
}

function checkoutCartFor($test, ?User $user = null): ProductVariant
{
    $variant = ProductVariant::factory()->create(['price_retail' => 100_000, 'weight_gram' => 1001]);
    StockBalance::factory()->create(['product_variant_id' => $variant->id, 'on_hand' => 10]);
    if ($user !== null) {
        $test->actingAs($user);
        $cart = Cart::query()->create(['user_id' => $user->id]);
    } else {
        $test->withSession(['cart_token' => 'checkout-fixture']);
        $cart = Cart::query()->create(['guest_token' => 'checkout-fixture']);
    }
    app(AddItemToCart::class)->handle($cart, $variant->id, 1);

    return $variant;
}

beforeEach(function () {
    $this->seed(SettingsSeeder::class);
    $this->withoutVite();
    Http::preventStrayRequests();
});

it('AC-5.1 rejects empty carts and requires guest identity before continuing', function () {
    $this->get(route('checkout.show'))->assertRedirect(route('cart.index'))->assertSessionHasErrors('cart');
    checkoutCartFor($this);
    $this->get(route('checkout.show'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('storefront/checkout/index')->where('step', 'address')->has('preview.lines', 1)->missing('preview.lines.0.unit_hpp'));
    $this->post(route('checkout.address'), [...checkoutAddressData(), 'customer_email' => ''])->assertSessionHasErrors('customer_email');
});

it('AC-5.2 accepts a new address and quotes shipping without creating an order', function () {
    checkoutCartFor($this);
    $fixture = app(Settings::class)->get('shipping.mock_rates');
    $this->post(route('checkout.address'), checkoutAddressData())->assertRedirect(route('checkout.show'));
    $this->get(route('checkout.show'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('storefront/checkout/index')->where('step', 'shipping')
        ->where('preview.rates.0.cost', 2 * $fixture['same_area_per_kg']));
    $this->assertDatabaseCount('orders', 0);
    $this->assertDatabaseCount('stock_reservations', 0);
    Http::assertNothingSent();
});

it('AC-5.2 scopes saved addresses to their owner and takes signed-in identity from the server', function () {
    $user = User::factory()->create();
    checkoutCartFor($this, $user);
    $owned = CustomerAddress::factory()->for($user)->create();
    $other = CustomerAddress::factory()->create();
    $this->get(route('checkout.show'))->assertInertia(fn (Assert $page) => $page->has('addresses', 1)->where('addresses.0.id', $owned->id));
    $this->post(route('checkout.address'), ['address_id' => $other->id, 'area_code' => 'AREA-OTHER'])->assertSessionHasErrors('address_id');
    $this->post(route('checkout.address'), ['address_id' => $owned->id, 'area_code' => 'AREA-OTHER', 'customer_email' => 'forged@example.test'])
        ->assertRedirect()->assertSessionHas('checkout.draft.customer_email', $user->email);
});

it('AC-5.6 shows a server summary before confirmation and ignores client prices', function () {
    checkoutCartFor($this);
    $this->post(route('checkout.address'), checkoutAddressData())->assertRedirect();
    $fixture = app(Settings::class)->get('shipping.mock_rates');
    $fee = 2 * $fixture['same_area_per_kg'];
    $this->post(route('checkout.shipping'), ['courier' => 'MOCK-REG', 'service' => 'REG', 'payment_method' => 'online', 'total' => 1, 'shipping_fee' => 1])->assertRedirect();
    $this->get(route('checkout.show'))->assertInertia(fn (Assert $page) => $page
        ->component('storefront/checkout/index')->where('step', 'review')->where('preview.subtotal', 100_000)
        ->where('preview.shipping_fee', $fee)->where('preview.total', 100_000 + $fee));
    $this->assertDatabaseCount('orders', 0);
});

it('AC-5.4 rejects unavailable couriers and keeps errors actionable', function () {
    checkoutCartFor($this);
    $this->post(route('checkout.address'), checkoutAddressData());
    $this->post(route('checkout.shipping'), ['courier' => 'FAKE', 'service' => 'FREE', 'payment_method' => 'online'])->assertSessionHasErrors('courier');
});

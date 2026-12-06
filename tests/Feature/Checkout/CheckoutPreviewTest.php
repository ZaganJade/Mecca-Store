<?php

use App\Models\User;
use App\Modules\Administration\Contracts\Settings;
use App\Modules\Catalog\Domain\ProductVariant;
use App\Modules\Checkout\Actions\AddItemToCart;
use App\Modules\Checkout\Domain\Cart;
use App\Modules\Customer\Domain\CustomerAddress;
use App\Modules\Inventory\Domain\StockBalance;
use Database\Seeders\SettingsSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

function checkoutAddressData(): array
{
    return [
        'customer_email' => 'fixture@example.test', 'recipient_name' => 'Fixture',
        'phone' => '081200000000', 'address_line' => 'Alamat fixture', 'city' => 'Fixture',
        'province' => 'Fixture', 'postal_code' => '00000',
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
    $this->post(route('checkout.address'), ['address_id' => $other->id])->assertSessionHasErrors('address_id');
    $this->post(route('checkout.address'), [
        'address_id' => $owned->id, 'customer_email' => 'forged@example.test',
        'recipient_name' => 'x', 'phone' => 'not-a-phone', 'postal_code' => 'abc',
    ])->assertRedirect()->assertSessionHas('checkout.draft.customer_email', $user->email);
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

it('derives the shipping area from the postal code mapping instead of trusting input', function () {
    checkoutCartFor($this);
    $this->post(route('checkout.address'), [...checkoutAddressData(), 'area_code' => 'FORGED'])->assertRedirect();

    $draft = session('checkout.draft');
    expect($draft['address']['area_code'])->toBe(app(Settings::class)->get('shipping.origin_area'));
});

it('AC-5.4 offers COD per courier rate and rejects rates that exceed the COD limit', function () {
    checkoutCartFor($this);
    DB::table('settings')->where('key', 'cod.max_order_value')->update(['value' => json_encode(140_000)]);
    $this->post(route('checkout.address'), [...checkoutAddressData(), 'postal_code' => '60243'])->assertRedirect();

    $fixture = app(Settings::class)->get('shipping.mock_rates');
    $regular = 2 * $fixture['other_area_per_kg'];
    $express = intdiv($regular * $fixture['express_multiplier_bps'] + 5000, 10000);

    $this->get(route('checkout.show'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('preview.rates.0.cost', $regular)->where('preview.rates.0.cod_eligible', true)
        ->where('preview.rates.1.cost', $express)->where('preview.rates.1.cod_eligible', false));

    $this->post(route('checkout.shipping'), ['courier' => 'MOCK-EXPRESS', 'service' => 'EXPRESS', 'payment_method' => 'cod'])
        ->assertSessionHasErrors('payment_method');
    $this->post(route('checkout.shipping'), ['courier' => 'MOCK-REG', 'service' => 'REG', 'payment_method' => 'cod'])
        ->assertRedirect(route('checkout.show'));
});

it('quotes an unmapped postal code as another area without offering COD', function () {
    checkoutCartFor($this);
    $this->post(route('checkout.address'), [...checkoutAddressData(), 'postal_code' => '99999'])->assertRedirect();
    $fixture = app(Settings::class)->get('shipping.mock_rates');

    $this->get(route('checkout.show'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('preview.rates.0.cost', 2 * $fixture['other_area_per_kg'])
        ->where('preview.rates.0.cod_eligible', false)
        ->where('preview.rates.1.cod_eligible', false));
});

it('AC-5.1 discards the guest checkout draft after login', function () {
    checkoutCartFor($this);
    $this->post(route('checkout.address'), checkoutAddressData())->assertRedirect();
    expect(session('checkout.draft'))->not->toBeNull();

    $user = User::factory()->create();
    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);
    $this->assertAuthenticatedAs($user);

    expect(session('checkout.draft'))->toBeNull()
        ->and(session('checkout.selection'))->toBeNull();
});

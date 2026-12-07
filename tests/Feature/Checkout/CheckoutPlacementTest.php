<?php

use App\Models\User;
use App\Modules\Administration\Contracts\Settings;
use App\Modules\Catalog\Domain\ProductVariant;
use App\Modules\Checkout\Actions\AddItemToCart;
use App\Modules\Checkout\Domain\Cart;
use App\Modules\Checkout\Domain\CheckoutAttempt;
use App\Modules\Customer\Domain\AgentProfile;
use App\Modules\Inventory\Contracts\StockAvailability;
use App\Modules\Inventory\Domain\StockBalance;
use App\Modules\Order\Domain\Events\OrderPlaced;
use App\Modules\Order\Domain\Order;
use App\Modules\Order\Domain\OrderStatus;
use App\Modules\Shipping\Contracts\ShippingPort;
use App\Modules\Shipping\Contracts\ShippingQuoteRequest;
use Carbon\CarbonImmutable;
use Database\Seeders\AgentLevelSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\CheckoutFixtures;

beforeEach(function () {
    $this->seed([SettingsSeeder::class, AgentLevelSeeder::class]);
    $this->withoutVite();
    Http::preventStrayRequests();
});

it('AC-5.7 creates order items reservations snapshots audit and attribution once through HTTP', function () {
    $user = User::factory()->create();
    $variant = CheckoutFixtures::cart($this, $user);
    $this->get('/?utm_source=instagram&utm_campaign=fixture');
    $token = CheckoutFixtures::review($this);
    $fee = 2 * app(Settings::class)->get('shipping.mock_rates')['same_area_per_kg'];
    $this->post(route('checkout.orders'), [
        'confirmed' => true, 'idempotency_key' => $token, 'total' => 1, 'source' => 'forged',
    ])->assertRedirect();
    $order = Order::query()->sole();
    expect($order->status)->toBe(OrderStatus::PendingPayment)->and($order->total)->toBe(100_000 + $fee)
        ->and($order->getAttribute('source'))->toBe('instagram')->and($order->items()->sole()->unit_price)->toBe(100_000);
    $this->assertDatabaseHas('stock_reservations', ['order_id' => $order->id, 'product_variant_id' => $variant->id, 'quantity' => 1]);
    $this->assertDatabaseHas('attributions', ['order_id' => $order->id, 'source' => 'instagram']);
    $this->assertDatabaseHas('activity_logs', ['action' => 'order.checkout_placed', 'object_id' => (string) $order->id]);
    $this->assertDatabaseCount('cart_items', 0);
    expect($order->expires_at->toIso8601String())->toBe(
        CarbonImmutable::parse(DB::table('stock_reservations')->value('expires_at'))->toIso8601String()
    );
    $this->post(route('checkout.orders'), ['confirmed' => true, 'idempotency_key' => $token])->assertRedirect(route('orders.confirmation', $order));
    $this->assertDatabaseCount('orders', 1);
    $this->assertDatabaseCount('stock_reservations', 1);
    $this->get(route('orders.confirmation', $order))->assertOk()->assertInertia(fn (Assert $page) => $page->component('storefront/order/confirmation'));
    Http::assertNothingSent();
});

it('AC-5.6 requires explicit confirmation and binds attempt tokens to the current cart', function () {
    CheckoutFixtures::cart($this);
    $token = CheckoutFixtures::review($this);
    $this->post(route('checkout.orders'), ['idempotency_key' => $token])->assertSessionHasErrors('confirmed');
    $this->withSession(['cart_token' => 'different-cart'])->post(route('checkout.orders'), ['confirmed' => true, 'idempotency_key' => $token])->assertNotFound();
    $this->assertDatabaseCount('orders', 0);
});

it('AC-5.3 rejects changed prices quantities or shipping quotes until the customer reviews again', function (string $change) {
    $variant = CheckoutFixtures::cart($this);
    $token = CheckoutFixtures::review($this);
    match ($change) {
        'price' => $variant->update(['price_retail' => $variant->price_retail + 1]),
        'quantity' => DB::table('cart_items')->update(['qty' => 2]),
        'shipping' => DB::table('settings')->where('key', 'shipping.mock_rates')->update([
            'value' => json_encode([...app(Settings::class)->get('shipping.mock_rates'), 'same_area_per_kg' => 99_999]),
        ]),
    };
    $this->post(route('checkout.orders'), ['confirmed' => true, 'idempotency_key' => $token])
        ->assertRedirect(route('checkout.show'))->assertSessionHasErrors('checkout');
    $this->assertDatabaseCount('orders', 0);
    $this->assertDatabaseCount('stock_reservations', 0);
})->with(['price', 'quantity', 'shipping']);

it('AC-5.3 and AC-5.8 reject inactive SKU with a message keyed to that line', function () {
    $variant = CheckoutFixtures::cart($this);
    $token = CheckoutFixtures::review($this);
    $variant->update(['status' => 'inactive']);
    $this->post(route('checkout.orders'), ['confirmed' => true, 'idempotency_key' => $token])->assertSessionHasErrors('items.'.$variant->id);
    $this->assertDatabaseCount('orders', 0);
});

it('AC-5.7 rolls back the whole order when the second stock reservation fails', function () {
    $first = CheckoutFixtures::cart($this);
    $second = ProductVariant::factory()->create();
    StockBalance::factory()->create(['product_variant_id' => $second->id, 'on_hand' => 10]);
    app(AddItemToCart::class)->handle(Cart::query()->sole(), $second->id, 1);
    $token = CheckoutFixtures::review($this);
    StockBalance::query()->where('product_variant_id', $second->id)->update(['on_hand' => 0]);
    $this->mock(StockAvailability::class, function ($mock) {
        $mock->shouldReceive('availableMany')->andReturnUsing(fn (array $ids): array => array_fill_keys($ids, 10));
    });
    Event::fake([OrderPlaced::class]);
    $this->post(route('checkout.orders'), ['confirmed' => true, 'idempotency_key' => $token])->assertSessionHasErrors('items.'.$second->id);
    $this->assertDatabaseCount('orders', 0);
    $this->assertDatabaseCount('order_items', 0);
    $this->assertDatabaseCount('order_status_histories', 0);
    $this->assertDatabaseCount('stock_reservations', 0);
    $this->assertDatabaseCount('attributions', 0);
    $this->assertDatabaseHas('stock_balances', ['product_variant_id' => $first->id, 'reserved' => 0]);
    $this->assertDatabaseCount('cart_items', 2);
    expect(CheckoutAttempt::query()->sole()->order_id)->toBeNull();
    Event::assertNotDispatched(OrderPlaced::class);
});

it('AC-5.9 rechecks active agent minimum quantity and snapshots server agent prices', function () {
    $level = app(Settings::class)->get('agent.levels')[0];
    $user = User::factory()->agent()->create();
    $variant = CheckoutFixtures::cart($this, $user, $level['min_order_qty']);
    $profile = AgentProfile::factory()->active($level['code'], $level['min_order_qty'])->create(['user_id' => $user->id]);
    $token = CheckoutFixtures::review($this);
    $profile->forceFill(['min_order_qty' => $level['min_order_qty'] + 1])->save();
    $this->post(route('checkout.orders'), ['confirmed' => true, 'idempotency_key' => $token])->assertSessionHasErrors('agent');
    $this->assertDatabaseCount('orders', 0);
    $profile->forceFill(['min_order_qty' => $level['min_order_qty']])->save();
    $token = CheckoutFixtures::review($this);
    $this->post(route('checkout.orders'), ['confirmed' => true, 'idempotency_key' => $token])->assertRedirect();
    $order = Order::query()->sole();
    expect($order->items()->sole()->unit_price)->toBe($variant->price_retail - intdiv($variant->price_retail * $level['discount_bps'] + 5000, 10000))
        ->and($order->getAttribute('agent_snapshot')['level'])->toBe($level['code']);
});

it('AC-5.3 refuses unimplemented voucher codes instead of silently ignoring them', function () {
    CheckoutFixtures::cart($this);
    $this->post(route('checkout.address'), CheckoutFixtures::address())->assertRedirect();
    $this->post(route('checkout.shipping'), [
        'courier' => 'MOCK-REG', 'service' => 'REG', 'payment_method' => 'online', 'voucher_code' => 'NOT-IMPLEMENTED',
    ])->assertSessionHasErrors('voucher_code');
    $this->assertDatabaseCount('orders', 0);
});

it('AC-5.7 never calls the shipping provider within the checkout transaction', function () {
    CheckoutFixtures::cart($this);
    $token = CheckoutFixtures::review($this);
    $driver = app(ShippingPort::class);
    $baseline = DB::transactionLevel();
    $this->mock(ShippingPort::class, function ($mock) use ($driver, $baseline) {
        $mock->shouldReceive('quote')->once()->andReturnUsing(function (ShippingQuoteRequest $request) use ($driver, $baseline): array {
            expect(DB::transactionLevel())->toBe($baseline);

            return $driver->quote($request);
        });
    });
    $this->post(route('checkout.orders'), ['confirmed' => true, 'idempotency_key' => $token])->assertRedirect();
    $this->assertDatabaseCount('orders', 1);
});

it('AC-5.5 rechecks COD eligibility and creates confirmed COD without marking it paid', function () {
    CheckoutFixtures::cart($this);
    $area = app(Settings::class)->get('cod.areas')[0];
    $token = CheckoutFixtures::review($this, 'cod', $area);
    DB::table('settings')->where('key', 'cod.areas')->update(['value' => '[]']);
    $this->post(route('checkout.orders'), ['confirmed' => true, 'idempotency_key' => $token])->assertSessionHasErrors('payment_method');
    $this->assertDatabaseCount('orders', 0);
    DB::table('settings')->where('key', 'cod.areas')->update(['value' => json_encode([$area])]);
    $token = CheckoutFixtures::review($this, 'cod', $area);
    $this->post(route('checkout.orders'), ['confirmed' => true, 'idempotency_key' => $token])->assertRedirect();
    expect(Order::query()->sole()->status)->toBe(OrderStatus::Confirmed);
});

it('gives guests a signed confirmation and never allows an unsigned order lookup', function () {
    CheckoutFixtures::cart($this);
    $token = CheckoutFixtures::review($this);
    $response = $this->post(route('checkout.orders'), ['confirmed' => true, 'idempotency_key' => $token])->assertRedirect();
    $order = Order::query()->sole();
    $this->get($response->headers->get('Location'))->assertOk()->assertInertia(fn (Assert $page) => $page->component('storefront/order/confirmation'));
    $this->get(route('orders.confirmation', $order))->assertNotFound();
});

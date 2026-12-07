<?php

use App\Models\User;
use App\Modules\Inventory\Contracts\StockReservations;
use App\Modules\Order\Domain\Actor;
use App\Modules\Order\Domain\Order;
use App\Modules\Order\Domain\OrderStatus;
use App\Modules\Order\Domain\OrderTransition;
use App\Modules\Order\Domain\PaymentMethod;
use App\Modules\Order\Listeners\ConfirmOrderOnPaymentPaid;
use App\Modules\Payment\Domain\Events\PaymentPaid;
use App\Modules\Shipping\Actions\HandoverShipment;
use App\Modules\Shipping\Domain\Exceptions\FulfillmentNotAllowed;
use App\Modules\Shipping\Domain\Shipment;
use App\Modules\Shipping\Domain\ShipmentStatus;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->withoutVite());

it('requires COD reservations to be committed before handover', function () {
    $order = Order::factory()->cod()->status(OrderStatus::Packed)->create();
    $shipment = Shipment::query()->create([
        'order_id' => $order->id,
        'courier' => 'mock-reg',
        'service' => 'REG',
        'awb' => 'MOCK-'.$order->order_number,
        'status' => ShipmentStatus::LabelCreated,
        'idempotency_key' => 'ship-order-'.$order->id,
    ]);
    $stock = Mockery::mock(StockReservations::class);
    $stock->shouldReceive('isCommitted')->once()->with($order->id)->andReturnFalse();
    $this->app->instance(StockReservations::class, $stock);

    expect(fn () => app(HandoverShipment::class)->handle(
        $order, null, Actor::admin(User::factory()->admin()->create()->id),
    ))->toThrow(FulfillmentNotAllowed::class);

    expect($order->fresh()->status)->toBe(OrderStatus::Packed)
        ->and($shipment->fresh()->status)->toBe(ShipmentStatus::LabelCreated);
});

it('confirms an online order exactly once after verified payment', function () {
    $order = Order::factory()->create([
        'payment_method' => PaymentMethod::Online,
        'status' => OrderStatus::PendingPayment,
    ]);
    $event = new PaymentPaid('verified-event-1', $order->id, $order->total, CarbonImmutable::now());

    app(ConfirmOrderOnPaymentPaid::class)->handle($event);
    app(ConfirmOrderOnPaymentPaid::class)->handle($event);

    expect($order->fresh()->status)->toBe(OrderStatus::Confirmed);
    $this->assertDatabaseCount('order_status_histories', 1);
    $this->assertDatabaseHas('order_status_histories', [
        'order_id' => $order->id,
        'transition' => OrderTransition::ConfirmPaid->value,
        'to_status' => OrderStatus::Confirmed->value,
    ]);
});

it('exposes pagination links for the fulfillment queue', function () {
    Order::factory()->cod()->count(16)->create();
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('admin.fulfillment.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('pagination.current_page', 1)
            ->where('pagination.last_page', 2)
            ->has('orders', 15)
            ->where('pagination.next_url', fn ($url) => is_string($url) && str_contains($url, 'page=2')));

    $this->actingAs($admin)
        ->get(route('admin.fulfillment.index', ['page' => 2]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('pagination.current_page', 2)
            ->where('pagination.last_page', 2)
            ->has('orders', 1));
});

it('does not create a shipping label when the order address is incomplete', function () {
    $admin = User::factory()->admin()->create();
    $order = Order::factory()->cod()->create(['shipping_address' => null]);

    $this->actingAs($admin)->post(route('admin.fulfillment.process', $order))->assertRedirect();
    $this->actingAs($admin)->post(route('admin.fulfillment.pack', $order), [
        'courier' => 'mock-reg', 'service' => 'REG',
    ])->assertSessionHasErrors('status');

    $this->assertDatabaseCount('shipments', 0);
});

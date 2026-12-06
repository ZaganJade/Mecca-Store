<?php

use App\Models\User;
use App\Modules\Catalog\Domain\ProductVariant;
use App\Modules\Inventory\Contracts\StockReservations;
use App\Modules\Inventory\Domain\ReservationStatus;
use App\Modules\Inventory\Domain\StockBalance;
use App\Modules\Inventory\Domain\StockReservation;
use App\Modules\Inventory\Infrastructure\StockReservationService;
use App\Modules\Inventory\Listeners\CommitCodStockOnShipmentCreated;
use App\Modules\Order\Domain\Order;
use App\Modules\Order\Domain\OrderStatus;
use App\Modules\Order\Domain\PaymentMethod;
use App\Modules\Shipping\Domain\Events\ShipmentCreated;
use App\Modules\Shipping\Domain\Shipment;
use App\Modules\Shipping\Domain\ShipmentStatus;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->withoutVite());

it('commits COD reservations once when a shipment-created event is retried', function () {
    $order = Order::factory()->cod()->status(OrderStatus::Processing)->create();
    $variant = ProductVariant::factory()->create();
    $balance = StockBalance::factory()->for($variant, 'variant')->create(['on_hand' => 10, 'reserved' => 0]);
    $stock = app(StockReservationService::class);
    $stock->reserve($order->id, [$variant->id => 2], now()->addHour());
    $event = new ShipmentCreated(
        eventId: 'shipment-created-1', shipmentId: 1, orderId: $order->id,
        orderNumber: $order->order_number, paymentMethod: PaymentMethod::Cod->value,
        courier: 'mock-reg', awb: 'MOCK-'.$order->order_number, occurredAt: CarbonImmutable::now(),
    );

    $listener = app(CommitCodStockOnShipmentCreated::class);
    $listener->handle($event);
    $listener->handle($event);

    expect($balance->fresh()->on_hand)->toBe(8)
        ->and($balance->fresh()->reserved)->toBe(0)
        ->and(StockReservation::query()->where('order_id', $order->id)->sole()->status)->toBe(ReservationStatus::Consumed)
        ->and($stock->isCommitted($order->id))->toBeTrue();
});

it('blocks COD handover while stock commit is pending', function () {
    $admin = User::factory()->admin()->create();
    $order = Order::factory()->cod()->status(OrderStatus::Processing)->create([
        'shipping_address' => [
            'recipient_name' => 'Penerima COD', 'phone' => '081234567890',
            'address_line' => 'Jl. Merdeka 1', 'city' => 'Surabaya', 'province' => 'Jawa Timur',
            'postal_code' => '60243', 'area_code' => 'AREA-COD-1',
        ],
    ]);
    $shipment = Shipment::query()->create([
        'order_id' => $order->id, 'courier' => 'mock-reg', 'service' => 'REG',
        'awb' => 'MOCK-'.$order->order_number, 'status' => ShipmentStatus::LabelCreated,
        'idempotency_key' => 'ship-order-'.$order->id,
    ]);
    $stock = Mockery::mock(StockReservations::class);
    $stock->shouldReceive('isCommitted')->once()->with($order->id)->andReturnFalse();
    $this->app->instance(StockReservations::class, $stock);

    $this->actingAs($admin)->post(route('admin.fulfillment.ship', $order))->assertSessionHasErrors('status');
    expect($order->fresh()->status)->toBe(OrderStatus::Processing)
        ->and($shipment->fresh()->status)->toBe(ShipmentStatus::LabelCreated);
});

it('does not request a shipping label when the order address is incomplete', function () {
    $admin = User::factory()->admin()->create();
    $order = Order::factory()->cod()->create(['shipping_address' => null]);

    $this->actingAs($admin)->post(route('admin.fulfillment.process', $order))->assertRedirect();
    $this->actingAs($admin)->post(route('admin.fulfillment.pack', $order), [
        'courier' => 'mock-reg', 'service' => 'REG',
    ])->assertSessionHasErrors('status');

    $this->assertDatabaseCount('shipments', 0);
});

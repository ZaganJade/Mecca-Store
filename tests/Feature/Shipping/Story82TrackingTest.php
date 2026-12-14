<?php

use App\Models\User;
use App\Modules\Administration\Domain\Setting;
use App\Modules\Identity\Domain\Enums\UserRole;
use App\Modules\Order\Contracts\OrderTransitions;
use App\Modules\Order\Domain\Order;
use App\Modules\Order\Domain\OrderStatus;
use App\Modules\Order\Domain\PaymentMethod;
use App\Modules\Order\Listeners\UpdateOrderStatusOnShipmentStatusChanged;
use App\Modules\Payment\Domain\CodSettlement;
use App\Modules\Payment\Domain\CodSettlementStatus;
use App\Modules\Payment\Domain\Payment;
use App\Modules\Payment\Domain\PaymentStatus;
use App\Modules\Payment\Domain\ReconciliationItem;
use App\Modules\Shipping\Actions\SyncShipmentTracking;
use App\Modules\Shipping\Contracts\TrackingEvent;
use App\Modules\Shipping\Contracts\TrackingPort;
use App\Modules\Shipping\Domain\Events\ShipmentCreated;
use App\Modules\Shipping\Domain\Events\ShipmentStatusChanged;
use App\Modules\Shipping\Domain\Shipment;
use App\Modules\Shipping\Domain\ShipmentStatus;
use App\Modules\Shipping\Jobs\PollShipmentTracking;
use App\Support\ProviderException;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

function makeTrackingAdmin(): User
{
    return User::factory()->create([
        'role' => UserRole::Owner,
        'email_verified_at' => now(),
        'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
        'two_factor_confirmed_at' => now(),
    ]);
}

it('AC-8.3 lets order owner view friendly tracking timeline with Inertia and blocks other customers', function () {
    $owner = User::factory()->create(['email_verified_at' => now()]);
    $otherCustomer = User::factory()->create(['email_verified_at' => now()]);

    $order = Order::factory()->create([
        'customer_id' => $owner->id,
        'payment_method' => PaymentMethod::Online,
        'status' => OrderStatus::Shipped,
        'total' => 210000,
    ]);

    $shipment = Shipment::query()->create([
        'order_id' => $order->id,
        'courier' => 'jne',
        'service' => 'REG',
        'awb' => 'MOCK-'.$order->order_number,
        'status' => ShipmentStatus::PickedUp,
        'idempotency_key' => 'track-view-'.$order->id,
    ]);

    // Pelanggan lain ditolak (404)
    $this->actingAs($otherCustomer)
        ->get(route('orders.tracking.show', $order))
        ->assertNotFound();

    // Sync tracking via job polling
    PollShipmentTracking::dispatchSync($shipment->id);

    // Pemilik order melihat timeline ramah pelanggan
    $this->actingAs($owner)
        ->get(route('orders.tracking.show', $order))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('storefront/shipping/tracking')
            ->where('tracking.order_number', $order->order_number)
            ->where('tracking.status', OrderStatus::Delivered->value)
            ->where('tracking.shipment.awb', 'MOCK-'.$order->order_number)
            ->has('tracking.timeline', 3));
});

it('AC-8.4 & AC-8.5 allows manual AWB entry, polls TrackingPort idempotently, and dispatches ShipmentStatusChanged', function () {
    Event::fake([ShipmentCreated::class]);

    $admin = makeTrackingAdmin();
    $order = Order::factory()->create([
        'payment_method' => PaymentMethod::Cod,
        'status' => OrderStatus::Shipped,
        'total' => 175000,
    ]);

    $shipment = Shipment::query()->create([
        'order_id' => $order->id,
        'courier' => 'jne',
        'service' => 'REG',
        'awb' => 'MOCK-OLD',
        'status' => ShipmentStatus::PickedUp,
        'idempotency_key' => 'manual-awb-'.$order->id,
    ]);

    // Input resi manual (AC-8.4)
    $this->actingAs($admin)
        ->post(route('admin.fulfillment.awb', $order), [
            'awb' => 'JNE-MANUAL-9988',
            'courier' => 'jne',
            'service' => 'YES',
        ])
        ->assertRedirect();

    expect($shipment->refresh()->awb)->toBe('JNE-MANUAL-9988');
    expect($shipment->service)->toBe('YES');

    $this->assertDatabaseHas('activity_logs', [
        'action' => 'shipping.awb_updated_manual',
        'object_type' => 'shipment',
        'object_id' => (string) $shipment->id,
    ]);

    // Polling tracking 2x -> event tidak terduplikasi (idempotent) dan memicu ShipmentStatusChanged (AC-8.5)
    $this->actingAs($admin)
        ->post(route('admin.fulfillment.sync-tracking', $order))
        ->assertRedirect();

    $this->actingAs($admin)
        ->post(route('admin.fulfillment.sync-tracking', $order))
        ->assertRedirect();

    expect($shipment->refresh()->status)->toBe(ShipmentStatus::Delivered);
    expect($order->refresh()->status)->toBe(OrderStatus::Delivered);
    expect($shipment->trackingEvents()->count())->toBe(3);

});

it('AC-8.6 opens COD reconciliation item automatically when COD delivery fails for RTS', function () {
    $order = Order::factory()->create([
        'payment_method' => PaymentMethod::Cod,
        'status' => OrderStatus::Shipped,
        'total' => 320000,
    ]);

    $payment = Payment::query()->create([
        'order_id' => $order->id,
        'provider' => 'cod',
        'method' => 'cod',
        'status' => PaymentStatus::Pending,
        'amount' => 320000,
        'refunded_amount' => 0,
        'idempotency_key' => 'cod-rts-'.$order->id,
    ]);

    CodSettlement::query()->create([
        'payment_id' => $payment->id,
        'order_id' => $order->id,
        'courier_code' => 'jnt',
        'expected_amount' => 320000,
        'discrepancy_amount' => 0,
        'status' => CodSettlementStatus::AwaitingCollection,
    ]);

    $shipment = Shipment::query()->create([
        'order_id' => $order->id,
        'courier' => 'jnt',
        'service' => 'EZ',
        'awb' => 'MOCK-'.$order->order_number.'-FAIL',
        'status' => ShipmentStatus::PickedUp,
        'idempotency_key' => 'cod-fail-'.$order->id,
    ]);

    PollShipmentTracking::dispatchSync($shipment->id);

    expect($shipment->refresh()->status)->toBe(ShipmentStatus::Failed);
    expect($order->refresh()->status)->toBe(OrderStatus::DeliveryFailed);

    $this->assertDatabaseHas('reconciliation_items', [
        'payment_id' => $payment->id,
        'provider' => 'cod',
        'reason' => ReconciliationItem::REASON_COD_DISCREPANCY,
        'status' => ReconciliationItem::STATUS_OPEN,
        'expected_amount' => 320000,
        'received_amount' => 0,
    ]);
});

it('schedules recurring shipment tracking polls', function () {
    $scheduled = collect(app(Schedule::class)->events())->first(
        fn ($event): bool => str_contains((string) $event->command, PollShipmentTracking::class)
            || ($event->description ?? '') === PollShipmentTracking::class,
    );

    expect($scheduled)->not->toBeNull()
        ->and($scheduled->expression)->toBe('*/5 * * * *');
});

it('rethrows retryable tracking provider failures so the queue retries the poll', function () {
    $order = Order::factory()->create([
        'payment_method' => PaymentMethod::Online,
        'status' => OrderStatus::Shipped,
    ]);
    $shipment = Shipment::query()->create([
        'order_id' => $order->id,
        'courier' => 'jne',
        'service' => 'REG',
        'awb' => 'JNE-RETRY-1',
        'status' => ShipmentStatus::PickedUp,
        'idempotency_key' => 'poll-retry-'.$order->id,
    ]);
    $trackingPort = Mockery::mock(TrackingPort::class);
    $trackingPort->shouldReceive('track')
        ->once()
        ->with('jne', 'JNE-RETRY-1')
        ->andThrow(new ProviderException('tracking_unavailable', retryable: true));
    app()->instance(TrackingPort::class, $trackingPort);

    expect(fn () => (new PollShipmentTracking($shipment->id))->handle(app(SyncShipmentTracking::class)))
        ->toThrow(ProviderException::class);
});

it('keeps Order transitions in the Order module when tracking updates a shipment', function () {
    Event::fake([ShipmentStatusChanged::class]);
    $order = Order::factory()->create([
        'payment_method' => PaymentMethod::Online,
        'status' => OrderStatus::Shipped,
    ]);
    $shipment = Shipment::query()->create([
        'order_id' => $order->id,
        'courier' => 'jne',
        'service' => 'REG',
        'awb' => 'JNE-TRACK-1',
        'status' => ShipmentStatus::PickedUp,
        'idempotency_key' => 'track-order-owner-'.$order->id,
    ]);
    $trackingPort = Mockery::mock(TrackingPort::class);
    $trackingPort->shouldReceive('track')->once()->andReturn([
        new TrackingEvent(
            rawStatus: 'DELIVERED',
            mappedStatus: ShipmentStatus::Delivered,
            description: 'Paket diterima.',
            location: 'Surabaya',
            occurredAt: CarbonImmutable::now(),
            rawPayload: ['code' => 'DELIVERED'],
        ),
    ]);
    app()->instance(TrackingPort::class, $trackingPort);
    $orderTransitions = Mockery::mock(OrderTransitions::class);
    $orderTransitions->shouldNotReceive('apply');
    app()->instance(OrderTransitions::class, $orderTransitions);

    app(SyncShipmentTracking::class)->handle($shipment);

    expect($shipment->fresh()->status)->toBe(ShipmentStatus::Delivered)
        ->and($order->fresh()->status)->toBe(OrderStatus::Shipped);
    Event::assertDispatched(ShipmentStatusChanged::class, fn (ShipmentStatusChanged $event): bool => $event->orderId === $order->id);
});

it('applies shipment terminal transitions through an idempotent Order listener', function () {
    $order = Order::factory()->create([
        'payment_method' => PaymentMethod::Online,
        'status' => OrderStatus::Shipped,
    ]);
    $event = new ShipmentStatusChanged(
        eventId: 'shipment-status-delivered-1',
        shipmentId: 1,
        orderId: $order->id,
        fromStatus: ShipmentStatus::PickedUp->value,
        toStatus: ShipmentStatus::Delivered->value,
        reason: 'Paket diterima.',
        occurredAt: CarbonImmutable::now(),
    );
    $listener = app(UpdateOrderStatusOnShipmentStatusChanged::class);

    $listener->handle($event);
    $listener->handle($event);

    expect($order->fresh()->status)->toBe(OrderStatus::Delivered);
    $this->assertDatabaseCount('order_status_histories', 1);
});

it('UC-009 shows a manual courier tracking link from settings as fallback', function () {
    $customer = User::factory()->create(['email_verified_at' => now()]);
    $order = Order::factory()->create(['customer_id' => $customer->id, 'status' => OrderStatus::Shipped]);
    Shipment::query()->create([
        'order_id' => $order->id,
        'courier' => 'jne',
        'service' => 'REG',
        'awb' => 'AWB 123',
        'status' => ShipmentStatus::PickedUp,
        'idempotency_key' => 'manual-link-'.$order->id,
    ]);

    $this->actingAs($customer)
        ->get(route('orders.tracking.show', $order))
        ->assertInertia(fn ($page) => $page->where('manual_tracking_url', null));

    Setting::query()->updateOrCreate(
        ['key' => 'shipping.tracking_urls'],
        ['value' => ['JNE' => 'https://kurir.example/lacak?resi={awb}', 'EVIL' => 'javascript:alert(1)']],
    );

    $this->actingAs($customer)
        ->get(route('orders.tracking.show', $order))
        ->assertInertia(fn ($page) => $page->where('manual_tracking_url', 'https://kurir.example/lacak?resi=AWB%20123'));
});

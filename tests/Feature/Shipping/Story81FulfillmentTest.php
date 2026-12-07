<?php

use App\Models\User;
use App\Modules\Identity\Domain\Enums\UserRole;
use App\Modules\Inventory\Contracts\StockReservations;
use App\Modules\Order\Domain\Order;
use App\Modules\Order\Domain\OrderStatus;
use App\Modules\Order\Domain\PaymentMethod;
use App\Modules\Payment\Domain\Payment;
use App\Modules\Payment\Domain\PaymentStatus;
use App\Modules\Shipping\Contracts\ShipmentRequest;
use App\Modules\Shipping\Contracts\ShipmentResult;
use App\Modules\Shipping\Contracts\ShippingPort;
use App\Modules\Shipping\Domain\Events\ShipmentCreated;
use App\Modules\Shipping\Domain\Shipment;
use App\Modules\Shipping\Domain\ShipmentStatus;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

function makeOpsAdmin(): User
{
    return User::factory()->create([
        'role' => UserRole::Owner,
        'email_verified_at' => now(),
        'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
        'two_factor_confirmed_at' => now(),
    ]);
}

beforeEach(fn () => $this->seed(SettingsSeeder::class));

function fulfillmentTestAddress(): array
{
    return [
        'recipient_name' => 'Penerima tes', 'phone' => '081234567890',
        'address_line' => 'Jl. Merdeka 1', 'district' => 'Wonokromo',
        'city' => 'Surabaya', 'province' => 'Jawa Timur',
        'postal_code' => '60243', 'area_code' => 'AREA-COD-1',
    ];
}

it('AC-8.1 renders admin fulfillment page with Inertia and blocks non-staff users', function () {
    $customer = User::factory()->create(['email_verified_at' => now()]);
    $this->actingAs($customer)
        ->get(route('admin.fulfillment.index'))
        ->assertForbidden();

    $admin = makeOpsAdmin();
    $order = Order::factory()->create([
        'payment_method' => PaymentMethod::Cod,
        'status' => OrderStatus::Confirmed,
        'total' => 180000,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.fulfillment.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/shipping/fulfillment')
            ->has('orders', 1)
            ->where('orders.0.order_number', $order->order_number)
            ->where('orders.0.status', OrderStatus::Confirmed->value)
            ->where('summary.confirmed', 1));
});

it('uses the shipping address recipient name when creating a shipment label', function () {
    Event::fake([ShipmentCreated::class]);
    $admin = makeOpsAdmin();
    $address = fulfillmentTestAddress();
    $address['recipient_name'] = 'Nama penerima alamat';
    $order = Order::factory()->create([
        'customer_name' => 'Nama akun pelanggan',
        'payment_method' => PaymentMethod::Cod,
        'status' => OrderStatus::Processing,
        'shipping_address' => $address,
    ]);

    $shippingPort = Mockery::mock(ShippingPort::class);
    $capturedRequest = null;
    $shippingPort->shouldReceive('createShipment')
        ->once()
        ->andReturnUsing(function (ShipmentRequest $request) use ($order, &$capturedRequest): ShipmentResult {
            $capturedRequest = $request;

            return new ShipmentResult('MOCK-'.$order->order_number, '/label');
        });
    app()->instance(ShippingPort::class, $shippingPort);

    $this->actingAs($admin)
        ->post(route('admin.fulfillment.pack', $order), ['courier' => 'jne', 'service' => 'REG'])
        ->assertRedirect();

    expect($capturedRequest?->recipient['name'] ?? null)->toBe($address['recipient_name']);
    expect($order->refresh()->status)->toBe(OrderStatus::Packed);
});

it('AC-8.1 & AC-8.2 processes COD order without paid payment, records packing/label/handover, and commits COD stock on ShipmentCreated', function () {
    $admin = makeOpsAdmin();
    $order = Order::factory()->create([
        'payment_method' => PaymentMethod::Cod,
        'status' => OrderStatus::Confirmed,
        'shipping_address' => fulfillmentTestAddress(),
        'total' => 250000,
        'shipping_fee' => 18000,
    ]);

    // Payment COD masih pending -> tetap eligible untuk fulfillment (AC-8.1)
    Payment::query()->create([
        'order_id' => $order->id,
        'provider' => 'cod',
        'method' => 'cod',
        'status' => PaymentStatus::Pending,
        'amount' => 250000,
        'refunded_amount' => 0,
        'idempotency_key' => 'cod-test-'.$order->id,
    ]);

    $stockMock = Mockery::mock(StockReservations::class);
    $stockMock->shouldReceive('commit')->once()->with($order->id);
    $stockMock->shouldReceive('isCommitted')->once()->with($order->id)->andReturnTrue();
    app()->instance(StockReservations::class, $stockMock);

    // Lompatan status confirmed -> packed ditolak server-side
    $this->actingAs($admin)
        ->post(route('admin.fulfillment.pack', $order), ['courier' => 'jne', 'service' => 'REG'])
        ->assertSessionHasErrors('status');
    expect($order->refresh()->status)->toBe(OrderStatus::Confirmed);

    // 1. confirmed -> processing
    $this->actingAs($admin)
        ->post(route('admin.fulfillment.process', $order))
        ->assertRedirect();
    expect($order->refresh()->status)->toBe(OrderStatus::Processing);

    // Lompatan status processing -> shipped ditolak server-side
    $this->actingAs($admin)
        ->post(route('admin.fulfillment.ship', $order))
        ->assertSessionHasErrors('status');
    expect($order->refresh()->status)->toBe(OrderStatus::Processing);

    // 2. processing -> packed + buat label via ShippingPort + dispatch ShipmentCreated (commit stok COD)
    $this->actingAs($admin)
        ->post(route('admin.fulfillment.pack', $order), [
            'courier' => 'jne',
            'service' => 'REG',
            'packing_notes' => 'Bubble wrap ganda',
        ])
        ->assertRedirect();

    $order->refresh();
    /** @var Shipment $shipment */
    $shipment = Shipment::query()->where('order_id', $order->id)->firstOrFail();

    expect($order->status)->toBe(OrderStatus::Packed);
    expect($shipment->status)->toBe(ShipmentStatus::LabelCreated);
    expect($shipment->awb)->toBe('MOCK-'.$order->order_number);
    expect($shipment->label_url)->toBe('/admin/shipping/labels/MOCK-'.$order->order_number);
    expect($shipment->packing_notes)->toBe('Bubble wrap ganda');
    expect($shipment->packed_at)->not->toBeNull();
    expect($shipment->label_created_at)->not->toBeNull();

    // Halaman label dapat dibuka oleh admin
    $this->actingAs($admin)
        ->get(route('admin.shipping.labels.show', ['awb' => $shipment->awb]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/shipping/label')
            ->where('shipment.awb', $shipment->awb));

    // 3. packed -> shipped (handover ke kurir)
    $this->actingAs($admin)
        ->post(route('admin.fulfillment.ship', $order), [
            'handover_notes' => 'Diserahkan ke kurir JNE pukul 15.00',
        ])
        ->assertRedirect();

    $order->refresh();
    $shipment->refresh();

    expect($order->status)->toBe(OrderStatus::Shipped);
    expect($shipment->status)->toBe(ShipmentStatus::PickedUp);
    expect($shipment->handover_notes)->toBe('Diserahkan ke kurir JNE pukul 15.00');
    expect($shipment->handed_over_at)->not->toBeNull();

    // 4. shipped -> delivered
    $this->actingAs($admin)
        ->post(route('admin.fulfillment.deliver', $order), [
            'notes' => 'Diterima langsung oleh pembeli',
        ])
        ->assertRedirect();

    $order->refresh();
    $shipment->refresh();

    expect($order->status)->toBe(OrderStatus::Delivered);
    expect($shipment->status)->toBe(ShipmentStatus::Delivered);
    expect($shipment->delivered_at)->not->toBeNull();

    $this->assertDatabaseHas('activity_logs', [
        'action' => 'shipping.order_packed_and_label_created',
        'object_type' => 'shipment',
        'object_id' => (string) $shipment->id,
    ]);
    $this->assertDatabaseHas('activity_logs', [
        'action' => 'shipping.shipment_handed_over',
        'object_type' => 'shipment',
        'object_id' => (string) $shipment->id,
    ]);
});

it('AC-8.1 requires online order to be paid before processing and does not re-commit stock on ShipmentCreated', function () {
    $admin = makeOpsAdmin();
    $order = Order::factory()->create([
        'payment_method' => PaymentMethod::Online,
        'status' => OrderStatus::Confirmed,
        'shipping_address' => fulfillmentTestAddress(),
        'total' => 300000,
    ]);

    $payment = Payment::query()->create([
        'order_id' => $order->id,
        'provider' => 'mock',
        'method' => 'va',
        'status' => PaymentStatus::Pending,
        'amount' => 300000,
        'refunded_amount' => 0,
        'idempotency_key' => 'online-test-'.$order->id,
    ]);

    // Online belum paid -> ditolak
    $this->actingAs($admin)
        ->post(route('admin.fulfillment.process', $order))
        ->assertSessionHasErrors('status');
    expect($order->refresh()->status)->toBe(OrderStatus::Confirmed);

    // Setelah paid -> boleh diproses; stok online TIDAK di-commit ulang oleh listener COD
    $payment->update(['status' => PaymentStatus::Paid, 'paid_at' => now()]);

    $stockMock = Mockery::mock(StockReservations::class);
    $stockMock->shouldNotReceive('commit');
    app()->instance(StockReservations::class, $stockMock);

    $this->actingAs($admin)
        ->post(route('admin.fulfillment.process', $order))
        ->assertRedirect();
    expect($order->refresh()->status)->toBe(OrderStatus::Processing);

    $this->actingAs($admin)
        ->post(route('admin.fulfillment.pack', $order), ['courier' => 'jnt', 'service' => 'EZ'])
        ->assertRedirect();
    expect($order->refresh()->status)->toBe(OrderStatus::Packed);
});

it('AC-8.1 handles delivery_failed and RTS flow with order_status delivery_failed and shipment_status failed', function () {
    Event::fake([ShipmentCreated::class]);
    $admin = makeOpsAdmin();

    $order = Order::factory()->create([
        'payment_method' => PaymentMethod::Cod,
        'status' => OrderStatus::Confirmed,
        'shipping_address' => fulfillmentTestAddress(),
        'total' => 150000,
    ]);

    $this->actingAs($admin)->post(route('admin.fulfillment.process', $order))->assertRedirect();
    $this->actingAs($admin)->post(route('admin.fulfillment.pack', $order), ['courier' => 'sicepat', 'service' => 'REG'])->assertRedirect();
    $stockMock = Mockery::mock(StockReservations::class);
    $stockMock->shouldReceive('isCommitted')->once()->with($order->id)->andReturnTrue();
    app()->instance(StockReservations::class, $stockMock);
    $this->actingAs($admin)->post(route('admin.fulfillment.ship', $order))->assertRedirect();
    // Gagal kirim -> order delivery_failed, shipment failed
    $this->actingAs($admin)
        ->post(route('admin.fulfillment.fail-delivery', $order), [
            'reason' => 'Alamat penerima tidak ditemukan',
        ])
        ->assertRedirect();

    $order->refresh();
    /** @var Shipment $shipment */
    $shipment = Shipment::query()->where('order_id', $order->id)->firstOrFail();

    expect($order->status)->toBe(OrderStatus::DeliveryFailed);
    expect($shipment->status)->toBe(ShipmentStatus::Failed);
    expect($shipment->failure_reason)->toBe('Alamat penerima tidak ditemukan');

    // RTS -> returning_to_sender -> returned_to_sender
    $this->actingAs($admin)
        ->post(route('admin.fulfillment.return-to-sender', $order), ['reason' => 'Batas 3x antar terlampaui'])
        ->assertRedirect();

    expect($order->refresh()->status)->toBe(OrderStatus::ReturningToSender);
    expect($shipment->refresh()->status)->toBe(ShipmentStatus::ReturningToSender);

    $this->actingAs($admin)
        ->post(route('admin.fulfillment.receive-rts', $order), ['notes' => 'Paket diterima kembali utuh'])
        ->assertRedirect();

    expect($order->refresh()->status)->toBe(OrderStatus::ReturnedToSender);
    expect($shipment->refresh()->status)->toBe(ShipmentStatus::ReturnedToSender);
});

it('AC-8.7 rejects regular cancellation once order is fulfilled (shipped or delivered)', function () {
    Event::fake([ShipmentCreated::class]);
    $admin = makeOpsAdmin();

    $order = Order::factory()->create([
        'payment_method' => PaymentMethod::Cod,
        'status' => OrderStatus::Confirmed,
        'shipping_address' => fulfillmentTestAddress(),
        'total' => 190000,
    ]);

    $this->actingAs($admin)->post(route('admin.fulfillment.process', $order))->assertRedirect();
    $this->actingAs($admin)->post(route('admin.fulfillment.pack', $order), ['courier' => 'jne', 'service' => 'REG'])->assertRedirect();
    $stockMock = Mockery::mock(StockReservations::class);
    $stockMock->shouldReceive('isCommitted')->once()->with($order->id)->andReturnTrue();
    app()->instance(StockReservations::class, $stockMock);
    $this->actingAs($admin)->post(route('admin.fulfillment.ship', $order))->assertRedirect();
    // Sudah shipped -> cancel jalur biasa wajib ditolak
    $this->actingAs($admin)
        ->post(route('admin.fulfillment.cancel', $order), [
            'reason' => 'Pembeli berubah pikiran',
        ])
        ->assertSessionHasErrors('status');
    expect($order->refresh()->status)->toBe(OrderStatus::Shipped);

    // Sudah delivered -> cancel jalur biasa juga wajib ditolak
    $this->actingAs($admin)->post(route('admin.fulfillment.deliver', $order))->assertRedirect();
    $this->actingAs($admin)
        ->post(route('admin.fulfillment.cancel', $order), [
            'reason' => 'Pembeli minta batal setelah terima barang',
        ])
        ->assertSessionHasErrors('status');
    expect($order->refresh()->status)->toBe(OrderStatus::Delivered);
});

<?php

use App\Modules\Order\Actions\OpenOrder;
use App\Modules\Order\Contracts\OrderTransitions;
use App\Modules\Order\Domain\Actor;
use App\Modules\Order\Domain\Exceptions\InvalidOrderTransition;
use App\Modules\Order\Domain\Order;
use App\Modules\Order\Domain\OrderNumber;
use App\Modules\Order\Domain\OrderStatus;
use App\Modules\Order\Domain\OrderStatusHistory;
use App\Modules\Order\Domain\OrderTransition;
use App\Modules\Order\Domain\PaymentMethod;
use Illuminate\Database\UniqueConstraintViolationException;

// Story 7.1 — Model Order dan State Machine (AC-7.1, AC-7.8, AC-7.9)

function openOrder(PaymentMethod $method = PaymentMethod::Online): Order
{
    return app(OpenOrder::class)->handle([
        'customer_name' => 'Pelanggan Uji',
        'customer_email' => 'pelanggan@example.test',
        'payment_method' => $method,
        'subtotal' => 250_000,
        'shipping_fee' => 18_000,
        'total' => 268_000,
        'expires_at' => $method === PaymentMethod::Online ? now()->addHour() : null,
    ], [[
        'sku' => 'MCK-001-M',
        'product_name' => 'Linen Trench Coat',
        'variant_label' => 'Moss · M',
        'quantity' => 1,
        'unit_price' => 250_000,
        'line_total' => 250_000,
    ]]);
}

function transitions(): OrderTransitions
{
    return app(OrderTransitions::class);
}

it('AC-7.1 gives each order a unique public reference separate from the primary key', function () {
    $orders = collect(range(1, 25))->map(fn () => openOrder());

    expect($orders->pluck('order_number')->unique())->toHaveCount(25);
    $orders->each(function (Order $order) {
        expect(OrderNumber::isValid($order->order_number))->toBeTrue()
            ->and($order->order_number)->not->toBe((string) $order->id);
    });
});

it('AC-7.1 rejects a duplicate order_number at the database level', function () {
    $order = Order::factory()->create();

    expect(fn () => Order::factory()->create(['order_number' => $order->order_number]))
        ->toThrow(UniqueConstraintViolationException::class);
});

it('AC-7.1 opens online orders as pending_payment and COD orders as confirmed', function () {
    expect(openOrder()->status)->toBe(OrderStatus::PendingPayment)
        ->and(openOrder(PaymentMethod::Cod)->status)->toBe(OrderStatus::Confirmed);
});

it('AC-7.1 traces an order end to end through its status history', function () {
    $order = openOrder();
    $admin = Actor::admin(1);

    transitions()->apply($order->id, OrderTransition::ConfirmPaid, Actor::system());
    transitions()->apply($order->id, OrderTransition::StartProcessing, $admin);
    transitions()->apply($order->id, OrderTransition::Pack, $admin);
    transitions()->apply($order->id, OrderTransition::Ship, $admin);
    transitions()->apply($order->id, OrderTransition::Deliver, Actor::system());
    $order = transitions()->apply($order->id, OrderTransition::Complete, Actor::system());

    expect($order->status)->toBe(OrderStatus::Completed);

    $trail = Order::query()->where('order_number', $order->order_number)->firstOrFail()->statusHistories;

    expect($trail->map(fn (OrderStatusHistory $h) => $h->transition->value)->all())
        ->toBe(['T-O01', 'T-O03', 'T-O06', 'T-O09', 'T-O10', 'T-O11', 'T-O16'])
        ->and($trail->last()->to_status)->toBe(OrderStatus::Completed);
});

it('AC-7.1 keeps status history append-only', function () {
    $history = openOrder()->statusHistories()->firstOrFail();

    expect(fn () => $history->update(['reason' => 'ubah']))->toThrow(LogicException::class)
        ->and(fn () => $history->delete())->toThrow(LogicException::class);
});

it('AC-7.8 restores the original status when an on_hold order is released', function () {
    $order = openOrder(PaymentMethod::Cod);
    $admin = Actor::admin(1);

    transitions()->apply($order->id, OrderTransition::StartProcessing, $admin);
    $held = transitions()->apply($order->id, OrderTransition::Hold, $admin, 'Item cacat');

    expect($held->status)->toBe(OrderStatus::OnHold)
        ->and($held->held_from)->toBe(OrderStatus::Processing);

    $released = transitions()->apply($order->id, OrderTransition::Release, $admin, 'Item diganti');

    expect($released->status)->toBe(OrderStatus::Processing)
        ->and($released->held_from)->toBeNull();
});

it('AC-7.8 rejects transitions outside the FSD 5.3.2 matrix with a clear message', function (
    OrderStatus $status,
    OrderTransition $transition,
    string $message,
) {
    $order = Order::factory()->status($status)->create();

    expect(fn () => transitions()->apply($order->id, $transition, Actor::admin(1), 'alasan'))
        ->toThrow(InvalidOrderTransition::class, $message);

    expect($order->refresh()->status)->toBe($status)
        ->and($order->statusHistories()->count())->toBe(0);
})->with([
    'pending_payment ke processing tanpa paid' => [OrderStatus::PendingPayment, OrderTransition::StartProcessing, 'tidak dapat menjalankan T-O06'],
    'lompat confirmed ke shipped' => [OrderStatus::Confirmed, OrderTransition::Ship, 'tidak dapat menjalankan T-O10'],
    'shipped dibatalkan' => [OrderStatus::Shipped, OrderTransition::Cancel, 'tidak dapat menjalankan T-O17'],
    'delivered dibatalkan' => [OrderStatus::Delivered, OrderTransition::Cancel, 'tidak dapat menjalankan T-O17'],
    'dari status final cancelled' => [OrderStatus::Cancelled, OrderTransition::Hold, 'sudah final'],
    'dari status final completed' => [OrderStatus::Completed, OrderTransition::Hold, 'sudah final'],
]);

it('AC-7.8 rejects an actor that the matrix does not allow', function () {
    $order = Order::factory()->status(OrderStatus::PendingPayment)->create();

    expect(fn () => transitions()->apply($order->id, OrderTransition::ConfirmPaid, Actor::admin(1)))
        ->toThrow(InvalidOrderTransition::class, 'tidak berwenang');

    $confirmed = Order::factory()->status(OrderStatus::Confirmed)->create();

    expect(fn () => transitions()->apply($confirmed->id, OrderTransition::StartProcessing, Actor::customer(5)))
        ->toThrow(InvalidOrderTransition::class, 'tidak berwenang');
});

it('AC-7.8 requires a reason for cancel and hold', function () {
    $order = Order::factory()->status(OrderStatus::PendingPayment)->create();

    expect(fn () => transitions()->apply($order->id, OrderTransition::CancelUnpaid, Actor::customer(5), '  '))
        ->toThrow(InvalidOrderTransition::class, 'Alasan wajib');
});

it('AC-7.8 lets customers cancel only before processing', function () {
    $confirmed = Order::factory()->status(OrderStatus::Confirmed)->create();
    $processing = Order::factory()->status(OrderStatus::Processing)->create();

    expect(transitions()->apply($confirmed->id, OrderTransition::Cancel, Actor::customer(5), 'Berubah pikiran')->status)
        ->toBe(OrderStatus::Cancelled);

    expect(fn () => transitions()->apply($processing->id, OrderTransition::Cancel, Actor::customer(5), 'Berubah pikiran'))
        ->toThrow(InvalidOrderTransition::class, 'sebelum diproses');

    expect(transitions()->apply($processing->id, OrderTransition::Cancel, Actor::admin(1), 'Stok rusak')->status)
        ->toBe(OrderStatus::Cancelled);
});

it('AC-7.8 does not allow creation transitions on an existing order', function () {
    $order = openOrder();

    expect(fn () => transitions()->apply($order->id, OrderTransition::PlaceCod, Actor::system()))
        ->toThrow(InvalidOrderTransition::class, 'hanya dipakai saat order dibuat');
});

it('AC-7.9 has no pre-order or Purchase Order status or path', function () {
    $statuses = array_map(fn (OrderStatus $s) => $s->value, OrderStatus::cases());

    expect($statuses)->toHaveCount(13);

    foreach ($statuses as $status) {
        expect($status)->not->toContain('pre')
            ->and($status)->not->toContain('purchase');
    }

    foreach (OrderTransition::cases() as $transition) {
        expect($transition->to(OrderStatus::Confirmed))->toBeInstanceOf(OrderStatus::class);
    }

    expect(array_map(fn (PaymentMethod $m) => $m->value, PaymentMethod::cases()))->toBe(['online', 'cod']);
});

<?php

use App\Models\User;
use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Catalog\Domain\ProductVariant;
use App\Modules\Inventory\Contracts\StockReservations;
use App\Modules\Inventory\Domain\ReservationStatus;
use App\Modules\Inventory\Domain\StockBalance;
use App\Modules\Inventory\Domain\StockMovement;
use App\Modules\Inventory\Domain\StockMovementType;
use App\Modules\Inventory\Domain\StockReservation;
use App\Modules\Order\Contracts\OrderCancellations;
use App\Modules\Order\Domain\Actor;
use App\Modules\Order\Domain\Order;
use App\Modules\Order\Domain\OrderStatus;
use App\Modules\Order\Domain\PaymentMethod;
use App\Modules\Payment\Actions\CreatePaymentCharge;
use App\Modules\Payment\Domain\Events\PaymentExpired;
use App\Modules\Payment\Domain\Events\PaymentPaid;
use App\Modules\Payment\Domain\Payment;
use App\Modules\Payment\Domain\PaymentEvent;
use App\Modules\Payment\Domain\PaymentStatus;
use App\Modules\Payment\Domain\ReconciliationItem;
use App\Modules\Payment\Jobs\ExpireOverduePayments;
use App\Modules\Payment\Jobs\ProcessPaymentEvent;
use Database\Seeders\SettingsSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;

// Story 6.3 — late payment dan expiry payment (AC-6.4, AC-6.6; FSD 5.3.3/5.3.7, T-O04).

beforeEach(fn () => $this->seed(SettingsSeeder::class));

/** @return array{Order, Payment, StockBalance} */
function story63PendingOnlineOrder(): array
{
    $variant = ProductVariant::factory()->create();
    $balance = StockBalance::factory()->create(['product_variant_id' => $variant->id, 'on_hand' => 10, 'reserved' => 0]);
    $order = Order::factory()->create(['total' => 150_000]);
    app(StockReservations::class)->reserveForPaymentMethod($order->id, [$variant->id => 2], PaymentMethod::Online);
    $payment = app(CreatePaymentCharge::class)->handle($order);

    return [$order, $payment, $balance];
}

function story63Webhook(Payment $payment, string $type, string $eventId): PaymentEvent
{
    return PaymentEvent::query()->create([
        'provider' => 'mock', 'provider_event_id' => $eventId,
        'provider_ref' => $payment->provider_ref, 'event_type' => $type,
        'amount' => $payment->amount, 'occurred_at' => now(), 'payload' => [],
        'status' => PaymentEvent::STATUS_RECEIVED,
    ]);
}

function story63ReleaseCount(Order $order): int
{
    return StockMovement::query()
        ->where('reference_type', 'order')
        ->where('reference_id', $order->id)
        ->where('type', StockMovementType::Release)
        ->count();
}

it('AC-6.6 expiry payment yang belum dibayar mengakhiri order dan melepas reservasi sekali', function () {
    [$order, $payment, $balance] = story63PendingOnlineOrder();
    expect($balance->refresh()->reserved)->toBe(2);
    $this->travel(2)->hours();

    dispatch_sync(new ExpireOverduePayments);
    dispatch_sync(new ExpireOverduePayments);

    expect($payment->refresh()->status)->toBe(PaymentStatus::Expired)
        ->and($order->refresh()->status)->toBe(OrderStatus::Expired)
        ->and($balance->refresh()->reserved)->toBe(0)
        ->and(story63ReleaseCount($order))->toBe(1);
    $this->assertDatabaseHas('activity_logs', ['action' => 'payment.expired', 'object_id' => (string) $payment->id]);
});

it('AC-6.6 event PaymentExpired dikirim sekali walau job dijalankan ulang', function () {
    Event::fake([PaymentExpired::class]);
    [$order, $payment] = story63PendingOnlineOrder();
    $this->travel(2)->hours();

    dispatch_sync(new ExpireOverduePayments);
    dispatch_sync(new ExpireOverduePayments);

    Event::assertDispatchedTimes(PaymentExpired::class, 1);
    Event::assertDispatched(PaymentExpired::class, fn (PaymentExpired $e): bool => $e->orderId === $order->id
        && $e->amount === $payment->amount);
});

it('AC-6.6 tidak menyentuh payment yang belum lewat batas atau sudah paid', function () {
    [$order, $payment, $balance] = story63PendingOnlineOrder();

    dispatch_sync(new ExpireOverduePayments);

    expect($payment->refresh()->status)->toBe(PaymentStatus::Pending)
        ->and($order->refresh()->status)->toBe(OrderStatus::PendingPayment)
        ->and($balance->refresh()->reserved)->toBe(2);
});

it('AC-6.6 webhook expired dari provider juga mengakhiri order dan melepas reservasi', function () {
    [$order, $payment, $balance] = story63PendingOnlineOrder();

    (new ProcessPaymentEvent(story63Webhook($payment, 'expired', 'evt-expired-1')->id))->handle(app(AuditLog::class));

    expect($payment->refresh()->status)->toBe(PaymentStatus::Expired)
        ->and($order->refresh()->status)->toBe(OrderStatus::Expired)
        ->and($balance->refresh()->reserved)->toBe(0);
});

it('AC-6.4 pembayaran setelah order expired masuk under_review tanpa menghidupkan order atau memakai reservasi', function () {
    [$order, $payment, $balance] = story63PendingOnlineOrder();
    $this->travel(2)->hours();
    dispatch_sync(new ExpireOverduePayments);
    Event::fake([PaymentPaid::class]);

    $event = story63Webhook($payment, 'paid', 'evt-late-paid-1');
    (new ProcessPaymentEvent($event->id))->handle(app(AuditLog::class));

    expect($payment->refresh()->status)->toBe(PaymentStatus::UnderReview)
        ->and($order->refresh()->status)->toBe(OrderStatus::Expired)
        ->and($balance->refresh()->reserved)->toBe(0)
        ->and(StockReservation::query()->where('order_id', $order->id)->pluck('status')->all())
        ->toBe([ReservationStatus::Released]);
    $this->assertDatabaseHas('reconciliation_items', [
        'payment_event_id' => $event->id,
        'reason' => ReconciliationItem::REASON_LATE_PAYMENT,
        'status' => ReconciliationItem::STATUS_OPEN,
    ]);
    Event::assertNotDispatched(PaymentPaid::class);
});

it('AC-6.4 pembayaran untuk order yang sudah dibatalkan masuk under_review walau payment belum kedaluwarsa', function () {
    [$order, $payment] = story63PendingOnlineOrder();
    $admin = User::factory()->admin()->create();
    app(OrderCancellations::class)->cancel($order->id, Actor::admin($admin->id), 'Pelanggan minta batal');
    Event::fake([PaymentPaid::class]);

    $event = story63Webhook($payment, 'paid', 'evt-paid-after-cancel');
    (new ProcessPaymentEvent($event->id))->handle(app(AuditLog::class));

    expect($payment->refresh()->status)->toBe(PaymentStatus::UnderReview)
        ->and($order->refresh()->status)->toBe(OrderStatus::Cancelled);
    $this->assertDatabaseHas('reconciliation_items', [
        'payment_event_id' => $event->id,
        'reason' => ReconciliationItem::REASON_LATE_PAYMENT,
    ]);
    Event::assertNotDispatched(PaymentPaid::class);
});

it('menjadwalkan expiry payment tiap menit tanpa tumpang tindih', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn ($event): bool => ($event->description ?? '') === ExpireOverduePayments::class);

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('* * * * *')
        ->and($event->withoutOverlapping)->toBeTrue();
});

<?php

use App\Models\User;
use App\Modules\Order\Domain\Order;
use App\Modules\Payment\Actions\CreatePaymentCharge;
use App\Modules\Payment\Domain\Payment;
use App\Modules\Payment\Domain\PaymentStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
});

it('AC-6.1 renders payment instruction page and creates pending charge outside DB transaction', function () {
    $user = User::factory()->create();
    $order = Order::factory()->create([
        'customer_id' => $user->id,
        'total' => 150000,
    ]);

    $this->actingAs($user)
        ->get(route('orders.payment.show', $order))
        ->assertOk()
        ->assertInertia(
            fn (Assert $page) => $page
                ->component('payments/show')
                ->where('order.order_number', $order->order_number)
                ->where('payment', null)
        );

    $this->actingAs($user)
        ->post(route('orders.payment.store', $order))
        ->assertRedirect(route('orders.payment.show', $order));

    $payment = Payment::query()->where('order_id', $order->id)->first();

    expect($payment)->not->toBeNull();
    expect($payment->status)->toBe(PaymentStatus::Pending);
    expect($payment->provider)->toBe('mock');
    expect($payment->provider_ref)->toStartWith('MOCK-PAY-');

    $this->assertDatabaseHas('activity_logs', [
        'action' => 'payment.charge_created',
        'object_type' => 'payment',
        'object_id' => (string) $payment->id,
    ]);

    $this->actingAs($user)
        ->get(route('orders.payment.show', $order))
        ->assertOk()
        ->assertInertia(
            fn (Assert $page) => $page
                ->component('payments/show')
                ->where('payment.status', PaymentStatus::Pending->value)
                ->where('payment.provider_ref', $payment->provider_ref)
        );
});

it('AC-6.1 does not mark payment as paid on browser redirect', function () {
    $user = User::factory()->create();
    $order = Order::factory()->create([
        'customer_id' => $user->id,
        'total' => 200000,
    ]);

    $this->actingAs($user)->post(route('orders.payment.store', $order));

    $this->actingAs($user)
        ->get(route('orders.payment.return', $order))
        ->assertRedirect(route('orders.payment.show', $order));

    $payment = Payment::query()->where('order_id', $order->id)->firstOrFail();

    expect($payment->status)->toBe(PaymentStatus::Pending);
    expect($payment->paid_at)->toBeNull();
});

it('AC-6.1 rejects calling CreatePaymentCharge inside an open database transaction', function () {
    $order = Order::factory()->create(['total' => 125000]);
    $action = app(CreatePaymentCharge::class);

    expect(fn () => DB::transaction(fn () => $action->handle($order)))
        ->toThrow(LogicException::class);
});

it('AC-6.9 handles deterministic mock failure (...01) and expired (...02) amount scenarios', function () {
    $user = User::factory()->create();

    $failedOrder = Order::factory()->create([
        'customer_id' => $user->id,
        'total' => 150001,
    ]);

    $this->actingAs($user)
        ->post(route('orders.payment.store', $failedOrder))
        ->assertRedirect(route('orders.payment.show', $failedOrder));

    $failedPayment = Payment::query()->where('order_id', $failedOrder->id)->firstOrFail();
    expect($failedPayment->status)->toBe(PaymentStatus::Failed);
    expect($failedPayment->failure_reason)->not->toBeNull();

    $expiredOrder = Order::factory()->create([
        'customer_id' => $user->id,
        'total' => 150002,
    ]);

    $this->actingAs($user)
        ->post(route('orders.payment.store', $expiredOrder))
        ->assertRedirect(route('orders.payment.show', $expiredOrder));

    $expiredPayment = Payment::query()->where('order_id', $expiredOrder->id)->firstOrFail();
    expect($expiredPayment->status)->toBe(PaymentStatus::Expired);
});

it('forbids other users from viewing or creating payment instructions for an order', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $order = Order::factory()->create([
        'customer_id' => $owner->id,
        'total' => 100000,
    ]);

    $this->actingAs($other)
        ->get(route('orders.payment.show', $order))
        ->assertForbidden();

    $this->actingAs($other)
        ->post(route('orders.payment.store', $order))
        ->assertForbidden();
});

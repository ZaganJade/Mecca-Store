<?php

use App\Models\User;
use App\Modules\Order\Domain\Order;
use App\Modules\Payment\Domain\Payment;
use App\Modules\Payment\Domain\PaymentStatus;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => $this->withoutVite());

it('resumes an interrupted charge using the existing payment attempt and key', function () {
    $user = User::factory()->create();
    $order = Order::factory()->create(['customer_id' => $user->id, 'total' => 150_000]);
    $attempt = Payment::query()->create([
        'order_id' => $order->id,
        'provider' => 'mock',
        'method' => 'online',
        'status' => PaymentStatus::Initiated,
        'amount' => $order->total,
        'idempotency_key' => 'previous-attempt',
        'expires_at' => $order->expires_at,
    ]);

    $this->actingAs($user)->post(route('orders.payment.store', $order))->assertRedirect();
    $this->assertDatabaseCount('payments', 1);
    expect($attempt->fresh()->status)->toBe(PaymentStatus::Pending)
        ->and($attempt->fresh()->idempotency_key)->toBe('previous-attempt');
});

it('does not create an online charge for a COD order', function () {
    $user = User::factory()->create();
    $order = Order::factory()->cod()->create(['customer_id' => $user->id]);

    $this->actingAs($user)->post(route('orders.payment.store', $order))->assertConflict();
    $this->assertDatabaseCount('payments', 0);
});

it('continues from a guest confirmation to payment using scoped signed links', function () {
    $order = Order::factory()->create(['total' => 150_000]);
    $confirmationUrl = URL::temporarySignedRoute('orders.confirmation', now()->addHour(), $order);
    $showUrl = URL::temporarySignedRoute('orders.payment.show', $order->expires_at, $order);
    $createUrl = URL::temporarySignedRoute('orders.payment.store', $order->expires_at, $order);

    $this->get($confirmationUrl)->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('payment_url', $showUrl));
    $this->get($showUrl)->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('create_url', $createUrl));
    $this->post($createUrl)->assertRedirect($showUrl);
    $this->get($showUrl)->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('payment.status', 'pending'));
});

<?php

use App\Models\User;
use App\Modules\Administration\Domain\ActivityLog;
use App\Modules\Order\Domain\Events\OrderCancelled;
use App\Modules\Order\Domain\Order;
use App\Modules\Order\Domain\OrderStatus;
use App\Modules\Order\Domain\PaymentMethod;
use Illuminate\Support\Facades\Event;
use Inertia\Testing\AssertableInertia as Assert;

// Story 7.3 — Pembatalan Order (AC-7.5, AC-7.6)

beforeEach(fn () => Event::fake([OrderCancelled::class]));

function orderOf(User $customer, OrderStatus $status, PaymentMethod $method = PaymentMethod::Online): Order
{
    return Order::factory()->status($status)->create([
        'customer_id' => $customer->id,
        'payment_method' => $method,
    ]);
}

it('AC-7.5 lets a customer cancel an unpaid order and releases the reservation', function () {
    $customer = User::factory()->create();
    $order = orderOf($customer, OrderStatus::PendingPayment);

    $this->actingAs($customer)
        ->post(route('orders.cancel', $order), ['reason' => 'Salah pilih ukuran'])
        ->assertRedirect(route('orders.show', $order));

    expect($order->refresh()->status)->toBe(OrderStatus::Cancelled)
        ->and($order->statusHistories()->latest('id')->first()->transition->value)->toBe('T-O05');

    Event::assertDispatched(OrderCancelled::class, fn (OrderCancelled $e) => $e->orderId === $order->id
        && $e->previousStatus === 'pending_payment'
        && $e->requiresRefund === false
        && $e->eventId !== '');
});

it('AC-7.5 opens the refund path when a paid order is cancelled', function () {
    $customer = User::factory()->create();
    $order = orderOf($customer, OrderStatus::Confirmed);

    $this->actingAs($customer)
        ->post(route('orders.cancel', $order), ['reason' => 'Berubah pikiran'])
        ->assertRedirect();

    expect($order->refresh()->status)->toBe(OrderStatus::Cancelled)
        ->and($order->statusHistories()->latest('id')->first()->transition->value)->toBe('T-O17');

    Event::assertDispatched(OrderCancelled::class, fn (OrderCancelled $e) => $e->requiresRefund);
});

it('AC-7.5 does not open a refund path for unpaid COD orders', function () {
    $customer = User::factory()->create();
    $order = orderOf($customer, OrderStatus::Confirmed, PaymentMethod::Cod);

    $this->actingAs($customer)->post(route('orders.cancel', $order), ['reason' => 'Tidak jadi'])->assertRedirect();

    Event::assertDispatched(OrderCancelled::class, fn (OrderCancelled $e) => ! $e->requiresRefund);
});

it('AC-7.5 allows cancellation only on statuses the matrix permits', function () {
    $customer = User::factory()->create();
    $processing = orderOf($customer, OrderStatus::Processing);
    $completed = orderOf($customer, OrderStatus::Completed);

    $this->actingAs($customer)
        ->post(route('orders.cancel', $processing), ['reason' => 'Tidak jadi'])
        ->assertSessionHasErrors(['cancel' => 'Pelanggan hanya dapat membatalkan order sebelum diproses.']);

    $this->actingAs($customer)
        ->post(route('orders.cancel', $completed), ['reason' => 'Tidak jadi'])
        ->assertSessionHasErrors('cancel');

    expect($processing->refresh()->status)->toBe(OrderStatus::Processing)
        ->and($completed->refresh()->status)->toBe(OrderStatus::Completed);

    Event::assertNotDispatched(OrderCancelled::class);
});

it('AC-7.5 lets admin cancel processing and packed orders with a reason', function () {
    $admin = User::factory()->admin()->create();
    $order = Order::factory()->status(OrderStatus::Packed)->create();

    $this->actingAs($admin)
        ->post(route('admin.orders.cancel', $order), ['reason' => ''])
        ->assertSessionHasErrors('reason');

    $this->actingAs($admin)
        ->post(route('admin.orders.cancel', $order), ['reason' => 'Barang rusak saat packing'])
        ->assertRedirect(route('admin.orders.show', $order));

    expect($order->refresh()->status)->toBe(OrderStatus::Cancelled);

    $log = ActivityLog::query()->sole();
    expect($log->action)->toBe('order.cancelled')
        ->and($log->actor_role)->toBe('admin')
        ->and($log->actor_id)->toBe($admin->id)
        ->and($log->object_id)->toBe($order->order_number)
        ->and($log->before_state)->toBe(['status' => 'packed'])
        ->and($log->actor_role)->toBe('admin')
        ->and($log->actor_id)->toBe($admin->id)
        ->and($log->object_id)->toBe($order->order_number)
        ->and($log->before_state)->toBe(['status' => 'packed'])
        ->and($log->reason)->toBe('Barang rusak saat packing');
});

it('AC-7.5 hides the cancel action from customers who do not own the order', function () {
    $order = orderOf(User::factory()->create(), OrderStatus::Confirmed);

    $this->actingAs(User::factory()->create())
        ->post(route('orders.cancel', $order), ['reason' => 'Iseng'])
        ->assertNotFound();

    expect($order->refresh()->status)->toBe(OrderStatus::Confirmed);
});

it('AC-7.5 tells the pages whether cancellation is available', function () {
    $customer = User::factory()->create();
    $confirmed = orderOf($customer, OrderStatus::Confirmed);
    $shipped = orderOf($customer, OrderStatus::Shipped);

    $this->actingAs($customer)->get(route('orders.show', $confirmed))
        ->assertInertia(fn (Assert $page) => $page->where('can_cancel', true));
    $this->actingAs($customer)->get(route('orders.show', $shipped))
        ->assertInertia(fn (Assert $page) => $page->where('can_cancel', false));

    $this->actingAs(User::factory()->admin()->create())->get(route('admin.orders.show', $shipped))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/order/show')
            ->where('cancellation', ['allowed' => false, 'owner_exception' => false]));

    $this->actingAs(User::factory()->owner()->create())->get(route('admin.orders.show', $shipped))
        ->assertInertia(fn (Assert $page) => $page->where('cancellation', ['allowed' => false, 'owner_exception' => true]));
});

it('AC-7.6 rejects cancellation after shipped and points to the return policy', function () {
    $admin = User::factory()->admin()->create();
    $order = Order::factory()->status(OrderStatus::Shipped)->create();

    $this->actingAs($admin)
        ->post(route('admin.orders.cancel', $order), ['reason' => 'Pelanggan minta batal'])
        ->assertSessionHasErrors(['cancel' => 'Order sudah dikirim. Gunakan pengajuan retur; pembatalan hanya bisa lewat pengecualian owner.']);

    $this->actingAs($admin)
        ->post(route('admin.orders.cancel', $order), ['reason' => 'Pelanggan minta batal', 'owner_exception' => true])
        ->assertSessionHasErrors(['cancel' => 'Pengecualian pembatalan setelah dikirim hanya dapat diberikan owner.']);

    expect($order->refresh()->status)->toBe(OrderStatus::Shipped)
        ->and(ActivityLog::query()->count())->toBe(0);
});

it('AC-7.6 lets the owner cancel after shipped as a logged exception', function () {
    $owner = User::factory()->owner()->create();
    $order = Order::factory()->status(OrderStatus::Delivered)->create();

    $this->actingAs($owner)
        ->post(route('admin.orders.cancel', $order), ['reason' => 'Kompensasi pelanggan VIP', 'owner_exception' => true])
        ->assertRedirect(route('admin.orders.show', $order));

    $history = $order->refresh()->statusHistories()->latest('id')->first();

    expect($order->status)->toBe(OrderStatus::Cancelled)
        ->and($history->is_exception)->toBeTrue()
        ->and($history->from_status)->toBe(OrderStatus::Delivered);

    expect(ActivityLog::query()->sole())
        ->action->toBe('order.cancelled_owner_exception')
        ->actor_role->toBe('owner')
        ->actor_role->toBe('owner')
        ->reason->toBe('Kompensasi pelanggan VIP');

    Event::assertDispatched(OrderCancelled::class, fn (OrderCancelled $e) => $e->ownerException && $e->requiresRefund);
});

it('keeps the activity log append-only', function () {
    $owner = User::factory()->owner()->create();
    $order = Order::factory()->status(OrderStatus::Confirmed)->create();
    $this->actingAs($owner)->post(route('admin.orders.cancel', $order), ['reason' => 'Uji log']);

    $log = ActivityLog::query()->sole();

    expect(fn () => $log->update(['reason' => 'ubah']))->toThrow(LogicException::class)
        ->and(fn () => $log->delete())->toThrow(LogicException::class);
});

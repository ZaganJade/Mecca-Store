<?php

use App\Models\User;
use App\Modules\Identity\Domain\Enums\UserRole;
use App\Modules\Order\Actions\OpenOrder;
use App\Modules\Order\Domain\Order;
use App\Modules\Order\Domain\OrderStatus;
use App\Modules\Order\Domain\PaymentMethod;
use App\Modules\Payment\Actions\CreateCodSettlement;
use App\Modules\Payment\Domain\CodSettlementStatus;
use App\Modules\Payment\Domain\PaymentStatus;
use Inertia\Testing\AssertableInertia;

it('initializes COD settlement when a COD order is placed', function () {
    $order = app(OpenOrder::class)->handle([
        'customer_name' => 'Pelanggan tes', 'customer_email' => 'customer@example.test',
        'payment_method' => PaymentMethod::Cod, 'subtotal' => 150_000, 'total' => 150_000,
    ], []);

    $this->assertDatabaseHas('cod_settlements', ['order_id' => $order->id, 'status' => 'awaiting_collection']);
    $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'method' => 'cod', 'status' => 'pending']);
});

it('does not record COD collection before delivery', function () {
    $order = Order::factory()->cod()->create();
    $settlement = app(CreateCodSettlement::class)->handle($order->id);
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('admin.payments.cod-settlements.collect', $settlement), ['collected_amount' => 1])
        ->assertSessionHasErrors('status');
    expect($settlement->fresh()->status)->toBe(CodSettlementStatus::AwaitingCollection);
});

it('requires an explicit remittance decision when recording a COD settlement', function () {
    $order = Order::factory()->cod()->status(OrderStatus::Delivered)->create();
    $settlement = app(CreateCodSettlement::class)->handle($order->id);
    $settlement->update(['status' => CodSettlementStatus::Collected]);
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('admin.payments.cod-settlements.settle', $settlement), [
        'received_amount' => $order->total,
    ])->assertSessionHasErrors('remitted');
    expect($settlement->fresh()->payment->status)->toBe(PaymentStatus::Pending);
});

it('requires owner approval and confirmed matching funds for manual reconciliation', function (bool $owner, int $amount) {
    $order = Order::factory()->cod()->status(OrderStatus::Delivered)->create(['total' => 150_000]);
    $settlement = app(CreateCodSettlement::class)->handle($order->id);
    $settlement->update(['status' => CodSettlementStatus::Discrepancy]);
    $settlement->payment->update(['status' => PaymentStatus::UnderReview]);
    $staff = User::factory()->withTwoFactor()->create(['role' => $owner ? UserRole::Owner : UserRole::Admin]);

    $response = $this->actingAs($staff)->post(route('admin.payments.cod-settlements.reconcile', $settlement), [
        'reconciled_amount' => $amount, 'remitted' => true, 'reconciliation_notes' => 'Pemeriksaan bukti setoran.',
    ]);
    $owner ? $response->assertSessionHasErrors('status') : $response->assertForbidden();
    expect($settlement->fresh()->payment->status)->toBe(PaymentStatus::UnderReview);
})->with(['non-owner' => [false, 150_000], 'no funds' => [true, 0], 'underpayment' => [true, 140_000]]);

it('paginates the COD queue and reuses the existing settlement for an order', function () {
    $this->withoutVite();
    $orders = Order::factory()->cod()->count(16)->create();
    $action = app(CreateCodSettlement::class);
    foreach ($orders as $order) {
        $action->handle($order->id);
    }
    $firstOrder = $orders->first();
    $settlement = $action->handle($firstOrder->id);
    $this->assertDatabaseCount('cod_settlements', 16);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.payments.cod-settlements.index', ['page' => 2]))
        ->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->where('pagination.page', 2)->where('pagination.last_page', 2)
        ->has('settlements', 1)->where('settlements.0.id', $settlement->id));
});

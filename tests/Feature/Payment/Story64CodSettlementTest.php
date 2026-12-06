<?php

use App\Models\User;
use App\Modules\Administration\Contracts\Settings;
use App\Modules\Identity\Domain\Enums\UserRole;
use App\Modules\Order\Domain\Order;
use App\Modules\Order\Domain\OrderStatus;
use App\Modules\Payment\Actions\CreateCodSettlement;
use App\Modules\Payment\Domain\CodSettlementStatus;
use App\Modules\Payment\Domain\Events\CodDiscrepancyFound;
use App\Modules\Payment\Domain\Events\CodSettled;
use App\Modules\Payment\Domain\Events\PaymentFailed;
use App\Modules\Payment\Domain\Events\PaymentPaid;
use App\Modules\Payment\Domain\PaymentStatus;
use App\Modules\Payment\Domain\ReconciliationItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

function makeFinanceAdmin(): User
{
    return User::factory()->create([
        'role' => UserRole::Owner,
        'email_verified_at' => now(),
        'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
        'two_factor_confirmed_at' => now(),
    ]);
}

function bindCodTolerance(int $tolerance): void
{
    $settings = Mockery::mock(Settings::class);
    $settings->shouldReceive('get')
        ->andReturnUsing(fn (string $key, mixed $default = null) => $key === 'cod.settlement_tolerance' ? $tolerance : $default);

    app()->instance(Settings::class, $settings);
}

it('AC-6.7 renders admin COD settlement page with Inertia and blocks non-staff users', function () {
    bindCodTolerance(500);

    $customer = User::factory()->create(['email_verified_at' => now()]);
    $this->actingAs($customer)
        ->get(route('admin.payments.cod-settlements.index'))
        ->assertForbidden();

    $admin = makeFinanceAdmin();
    $order = Order::factory()->cod()->create(['total' => 200000]);
    app(CreateCodSettlement::class)->handle($order->id, 'jne');

    $this->actingAs($admin)
        ->get(route('admin.payments.cod-settlements.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/payment/cod-settlements')
            ->where('settlementTolerance', 500)
            ->has('settlements', 1)
            ->where('settlements.0.status', CodSettlementStatus::AwaitingCollection->value)
            ->where('settlements.0.payment_status', PaymentStatus::Pending->value)
            ->where('summary.awaiting_collection', 1));
});

it('AC-6.7 transitions COD awaiting_collection -> collected -> settled within tolerance and only then marks payment paid', function () {
    Event::fake([CodSettled::class, PaymentPaid::class]);
    bindCodTolerance(1000);

    $admin = makeFinanceAdmin();
    $order = Order::factory()->cod()->status(OrderStatus::Delivered)->create(['total' => 150000]);
    $settlement = app(CreateCodSettlement::class)->handle($order->id, 'jne');

    expect($settlement->status)->toBe(CodSettlementStatus::AwaitingCollection);
    expect($settlement->payment->status)->toBe(PaymentStatus::Pending);

    // Tidak boleh langsung settled sebelum collected
    $this->actingAs($admin)
        ->post(route('admin.payments.cod-settlements.settle', $settlement), [
            'received_amount' => 150000,
            'remitted' => true,
        ])
        ->assertSessionHasErrors('status');

    $settlement->refresh();
    expect($settlement->status)->toBe(CodSettlementStatus::AwaitingCollection);
    expect($settlement->payment->status)->toBe(PaymentStatus::Pending);

    // 1. Delivered -> collected (payment MASIH pending, belum paid)
    $this->actingAs($admin)
        ->post(route('admin.payments.cod-settlements.collect', $settlement), [
            'collected_amount' => 150000,
        ])
        ->assertRedirect();

    $settlement->refresh();
    $settlement->payment->refresh();
    expect($settlement->status)->toBe(CodSettlementStatus::Collected);
    expect($settlement->payment->status)->toBe(PaymentStatus::Pending);
    Event::assertNotDispatched(PaymentPaid::class);

    // 2. Dana diterima toko dalam toleransi (selisih 500 <= 1000) -> settled + payment paid
    $this->actingAs($admin)
        ->post(route('admin.payments.cod-settlements.settle', $settlement), [
            'received_amount' => 149500,
            'remitted' => true,
            'settlement_reference' => 'SET-COD-001',
        ])
        ->assertRedirect();

    $settlement->refresh();
    $settlement->payment->refresh();

    expect($settlement->status)->toBe(CodSettlementStatus::Settled);
    expect($settlement->settled_amount)->toBe(149500);
    expect($settlement->discrepancy_amount)->toBe(-500);
    expect($settlement->payment->status)->toBe(PaymentStatus::Paid);
    expect($settlement->payment->paid_at)->not->toBeNull();

    Event::assertDispatchedTimes(CodSettled::class, 1);
    Event::assertDispatchedTimes(PaymentPaid::class, 1);

    $this->assertDatabaseHas('activity_logs', [
        'action' => 'payment.cod_settled',
        'object_type' => 'cod_settlement',
        'object_id' => (string) $settlement->id,
    ]);
});

it('AC-6.7 marks delivery_failed or RTS as failed and dispatches PaymentFailed', function () {
    Event::fake([PaymentFailed::class, PaymentPaid::class]);

    $admin = makeFinanceAdmin();
    $order = Order::factory()->cod()->status(OrderStatus::DeliveryFailed)->create(['total' => 120000]);
    $settlement = app(CreateCodSettlement::class)->handle($order->id, 'sicepat');

    $this->actingAs($admin)
        ->post(route('admin.payments.cod-settlements.fail', $settlement), [
            'reason' => 'Pembeli menolak paket (RTS)',
        ])
        ->assertRedirect();

    $settlement->refresh();
    $settlement->payment->refresh();

    expect($settlement->status)->toBe(CodSettlementStatus::Failed);
    expect($settlement->payment->status)->toBe(PaymentStatus::Failed);
    Event::assertDispatchedTimes(PaymentFailed::class, 1);
    Event::assertNotDispatched(PaymentPaid::class);
});

it('AC-6.7 marks amount mismatch beyond tolerance as discrepancy and only settles via reconciliation', function () {
    Event::fake([CodDiscrepancyFound::class, CodSettled::class, PaymentPaid::class]);
    bindCodTolerance(500);

    $admin = makeFinanceAdmin();
    $order = Order::factory()->cod()->status(OrderStatus::Delivered)->create(['total' => 200000]);
    $settlement = app(CreateCodSettlement::class)->handle($order->id, 'jnt');

    $this->actingAs($admin)
        ->post(route('admin.payments.cod-settlements.collect', $settlement), [
            'collected_amount' => 200000,
        ])
        ->assertRedirect();

    // Selisih 10.000 melebihi toleransi 500 -> discrepancy, payment jadi under_review
    $this->actingAs($admin)
        ->post(route('admin.payments.cod-settlements.settle', $settlement), [
            'received_amount' => 190000,
            'remitted' => true,
            'settlement_reference' => 'SET-COD-DIFF',
        ])
        ->assertRedirect();

    $settlement->refresh();
    $settlement->payment->refresh();

    expect($settlement->status)->toBe(CodSettlementStatus::Discrepancy);
    expect($settlement->discrepancy_amount)->toBe(-10000);
    expect($settlement->payment->status)->toBe(PaymentStatus::UnderReview);

    $this->assertDatabaseHas('reconciliation_items', [
        'payment_id' => $settlement->payment_id,
        'reason' => ReconciliationItem::REASON_COD_DISCREPANCY,
        'expected_amount' => 200000,
        'received_amount' => 190000,
        'status' => ReconciliationItem::STATUS_OPEN,
    ]);

    Event::assertDispatchedTimes(CodDiscrepancyFound::class, 1);
    Event::assertNotDispatched(PaymentPaid::class);

    // Discrepancy TIDAK boleh di-settle lewat endpoint settle biasa
    $this->actingAs($admin)
        ->post(route('admin.payments.cod-settlements.settle', $settlement), [
            'received_amount' => 200000,
            'remitted' => true,
        ])
        ->assertSessionHasErrors('status');

    // Harus lewat rekonsiliasi -> baru menjadi settled & payment paid
    $owner = User::factory()->owner()->create();
    $this->actingAs($owner)
        ->post(route('admin.payments.cod-settlements.reconcile', $settlement), [
            'reconciled_amount' => 200000,
            'remitted' => true,
            'reconciliation_notes' => 'Kurir melunasi kekurangan Rp10.000 via transfer bank.',
            'settlement_reference' => 'RECON-COD-001',
        ])
        ->assertRedirect();

    $settlement->refresh();
    $settlement->payment->refresh();

    expect($settlement->status)->toBe(CodSettlementStatus::Settled);
    expect($settlement->settled_amount)->toBe(200000);
    expect($settlement->reconciliation_notes)->toContain('Rp10.000');
    expect($settlement->payment->status)->toBe(PaymentStatus::Paid);

    $this->assertDatabaseHas('reconciliation_items', [
        'payment_id' => $settlement->payment_id,
        'reason' => ReconciliationItem::REASON_COD_DISCREPANCY,
        'status' => ReconciliationItem::STATUS_RESOLVED,
    ]);

    Event::assertDispatchedTimes(CodSettled::class, 1);
    Event::assertDispatchedTimes(PaymentPaid::class, 1);
});

it('AC-6.7 marks unremitted COD funds as discrepancy', function () {
    Event::fake([CodDiscrepancyFound::class, PaymentPaid::class]);
    bindCodTolerance(0);

    $admin = makeFinanceAdmin();
    $order = Order::factory()->cod()->status(OrderStatus::Delivered)->create(['total' => 175000]);
    $settlement = app(CreateCodSettlement::class)->handle($order->id, 'jne');

    $this->actingAs($admin)
        ->post(route('admin.payments.cod-settlements.collect', $settlement), ['collected_amount' => $order->total])
        ->assertRedirect();

    $this->actingAs($admin)
        ->post(route('admin.payments.cod-settlements.settle', $settlement), [
            'received_amount' => 0,
            'remitted' => false,
            'reason' => 'Kurir belum menyetor dana melewati batas SLA.',
        ])
        ->assertRedirect();

    $settlement->refresh();
    $settlement->payment->refresh();

    expect($settlement->status)->toBe(CodSettlementStatus::Discrepancy);
    expect($settlement->payment->status)->toBe(PaymentStatus::UnderReview);
    Event::assertDispatchedTimes(CodDiscrepancyFound::class, 1);
    Event::assertNotDispatched(PaymentPaid::class);
});

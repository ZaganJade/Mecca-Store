<?php

use App\Models\User;
use App\Modules\Order\Domain\Order;
use App\Modules\Order\Domain\OrderStatus;
use App\Modules\Payment\Actions\CreatePaymentCharge;
use App\Modules\Payment\Contracts\PaymentGatewayPort;
use App\Modules\Payment\Domain\Events\PaymentPaid;
use App\Modules\Payment\Domain\Payment;
use App\Modules\Payment\Domain\PaymentEvent;
use App\Modules\Payment\Domain\PaymentStatus;
use App\Modules\Payment\Domain\ReconciliationItem;
use App\Modules\Payment\Jobs\ReconcilePayments;
use Database\Seeders\SettingsSeeder;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

// Story 6.5 — rekonsiliasi periodik dan halaman payment (AC-6.5, AC-6.8; AKS-05).

beforeEach(function () {
    $this->seed(SettingsSeeder::class);
    $this->withoutVite();
    Http::preventStrayRequests();
});

function story65Payment(int $total = 150_000): Payment
{
    return app(CreatePaymentCharge::class)->handle(Order::factory()->create(['total' => $total]));
}

/** Provider menerima dana, tetapi webhook tidak pernah sampai. */
function story65ProviderPaid(Payment $payment, ?int $amount = null): void
{
    app(PaymentGatewayPort::class)->setMockStatus($payment->provider_ref, PaymentStatus::Paid, $amount ?? $payment->amount, now()->toImmutable());
}

function story65FlaggedItem(): ReconciliationItem
{
    $payment = story65Payment();
    story65ProviderPaid($payment);
    dispatch_sync(new ReconcilePayments);

    return ReconciliationItem::query()->where('payment_id', $payment->id)->sole();
}

it('AC-6.5 rekonsiliasi periodik menandai payment yang paid di provider tetapi belum paid internal', function () {
    Event::fake([PaymentPaid::class]);
    $drift = story65Payment();
    $inSync = story65Payment();
    story65ProviderPaid($drift);

    dispatch_sync(new ReconcilePayments);
    dispatch_sync(new ReconcilePayments);

    expect($drift->refresh()->status)->toBe(PaymentStatus::UnderReview)
        ->and($inSync->refresh()->status)->toBe(PaymentStatus::Pending);
    $this->assertDatabaseCount('reconciliation_items', 1);
    $this->assertDatabaseHas('reconciliation_items', [
        'payment_id' => $drift->id,
        'reason' => ReconciliationItem::REASON_PROVIDER_PAID,
        'expected_amount' => $drift->amount,
        'received_amount' => $drift->amount,
        'status' => ReconciliationItem::STATUS_OPEN,
    ]);
    $this->assertDatabaseHas('activity_logs', ['action' => 'payment.reconciliation_mismatch', 'object_id' => (string) $drift->id]);
    Event::assertNotDispatched(PaymentPaid::class);
});

it('AC-6.5 nominal provider yang berbeda dicatat sebagai amount_mismatch', function () {
    $payment = story65Payment();
    story65ProviderPaid($payment, $payment->amount - 1_000);

    dispatch_sync(new ReconcilePayments);

    $this->assertDatabaseHas('reconciliation_items', [
        'payment_id' => $payment->id,
        'reason' => ReconciliationItem::REASON_AMOUNT_MISMATCH,
        'received_amount' => $payment->amount - 1_000,
    ]);
});

it('AC-6.5 kegagalan provider untuk satu payment tidak menghentikan rekonsiliasi payment lain', function () {
    $unknown = story65Payment();
    $unknown->forceFill(['provider_ref' => 'MOCK-TIDAK-DIKENAL'])->save();
    $drift = story65Payment();
    story65ProviderPaid($drift);

    dispatch_sync(new ReconcilePayments);

    expect($unknown->refresh()->status)->toBe(PaymentStatus::Pending)
        ->and($drift->refresh()->status)->toBe(PaymentStatus::UnderReview);
});

it('AC-6.5 manual paid wajib owner, alasan, dan tercatat di activity log', function () {
    Event::fake([PaymentPaid::class]);
    $item = story65FlaggedItem();
    $url = route('admin.payments.reconciliation.mark-paid', $item);

    $this->actingAs(User::factory()->admin()->create())->post($url, ['reason' => 'Mutasi bank cocok'])->assertForbidden();
    $owner = User::factory()->owner()->create();
    $this->actingAs($owner)->post($url, ['reason' => ''])->assertSessionHasErrors('reason');
    expect($item->payment->refresh()->status)->toBe(PaymentStatus::UnderReview);

    $this->actingAs($owner)->post($url, ['reason' => 'Mutasi bank cocok'])->assertRedirect()->assertSessionHasNoErrors();

    expect($item->refresh()->status)->toBe(ReconciliationItem::STATUS_RESOLVED)
        ->and($item->resolved_by)->toBe($owner->id)
        ->and($item->payment->refresh()->status)->toBe(PaymentStatus::Paid);
    $this->assertDatabaseHas('activity_logs', [
        'action' => 'payment.manual_paid',
        'object_id' => (string) $item->payment_id,
        'reason' => 'Mutasi bank cocok',
    ]);
    Event::assertDispatched(PaymentPaid::class, fn (PaymentPaid $e): bool => $e->orderId === $item->payment->order_id);
});

it('AC-6.8 manual paid ditolak server-side untuk order yang sudah ditutup', function () {
    Event::fake([PaymentPaid::class]);
    $item = story65FlaggedItem();
    Order::query()->whereKey($item->payment->order_id)->update(['status' => OrderStatus::Expired]);

    $this->actingAs(User::factory()->owner()->create())
        ->post(route('admin.payments.reconciliation.mark-paid', $item), ['reason' => 'Coba tandai paid'])
        ->assertSessionHasErrors('reconciliation');

    expect($item->refresh()->status)->toBe(ReconciliationItem::STATUS_OPEN)
        ->and($item->payment->refresh()->status)->toBe(PaymentStatus::UnderReview);
    Event::assertNotDispatched(PaymentPaid::class);
});

it('AC-6.5 owner dapat menyelesaikan selisih tanpa mengubah status payment', function () {
    $item = story65FlaggedItem();
    $owner = User::factory()->owner()->create();

    $this->actingAs($owner)
        ->post(route('admin.payments.reconciliation.resolve', $item), ['reason' => 'Akan direfund lewat retur'])
        ->assertRedirect()->assertSessionHasNoErrors();

    expect($item->refresh()->status)->toBe(ReconciliationItem::STATUS_RESOLVED)
        ->and($item->notes)->toBe('Akan direfund lewat retur')
        ->and($item->payment->refresh()->status)->toBe(PaymentStatus::UnderReview);
    $this->assertDatabaseHas('activity_logs', ['action' => 'payment.reconciliation_resolved', 'object_id' => (string) $item->id]);

    $this->actingAs($owner)
        ->post(route('admin.payments.reconciliation.resolve', $item), ['reason' => 'Ulang'])
        ->assertSessionHasErrors('reconciliation');
});

it('AC-6.8 selisih COD tetap diselesaikan lewat halaman settlement COD', function () {
    $item = ReconciliationItem::query()->create([
        'provider' => 'cod', 'reason' => ReconciliationItem::REASON_COD_DISCREPANCY, 'status' => ReconciliationItem::STATUS_OPEN,
    ]);

    $this->actingAs(User::factory()->owner()->create())
        ->post(route('admin.payments.reconciliation.resolve', $item), ['reason' => 'Bukan di sini'])
        ->assertSessionHasErrors('reconciliation');

    expect($item->refresh()->status)->toBe(ReconciliationItem::STATUS_OPEN);
});

it('AC-6.8 admin melihat payment, event, dan rekonsiliasi; hanya owner yang dapat menyelesaikan', function () {
    $item = story65FlaggedItem();
    PaymentEvent::query()->create([
        'provider' => 'mock', 'provider_event_id' => 'evt-page-1', 'provider_ref' => $item->provider_ref,
        'event_type' => 'paid', 'amount' => 1, 'occurred_at' => now(), 'payload' => ['secret' => 'jangan-tampil'],
        'status' => PaymentEvent::STATUS_IGNORED,
    ]);

    $this->get(route('admin.payments.index'))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->get(route('admin.payments.index'))->assertForbidden();

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.payments.index'))
        ->assertOk()
        ->assertDontSee('jangan-tampil')
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/payment/index')
            ->where('canResolve', false)
            ->has('payments.data', 1)
            ->where('payments.data.0.status', 'under_review')
            ->has('events', 1)
            ->where('events.0.event_type', 'paid')
            ->has('reconciliationItems', 1)
            ->where('reconciliationItems.0.reason', ReconciliationItem::REASON_PROVIDER_PAID)
            ->where('reconciliationItems.0.can_mark_paid', true));

    $this->actingAs(User::factory()->owner()->create())
        ->get(route('admin.payments.index', ['status' => 'pending']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('canResolve', true)
            ->where('filters.status', 'pending')
            ->has('payments.data', 0));
});

<?php

use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Order\Domain\Order;
use App\Modules\Payment\Actions\CreatePaymentCharge;
use App\Modules\Payment\Domain\Events\PaymentPaid;
use App\Modules\Payment\Domain\PaymentEvent;
use App\Modules\Payment\Domain\PaymentStatus;
use App\Modules\Payment\Domain\ReconciliationItem;
use App\Modules\Payment\Jobs\ProcessPaymentEvent;
use Illuminate\Support\Facades\Event;

it('keeps invalid or unresolved paid events out of settlement', function (
    PaymentStatus $initial, int $amount, bool $late, bool $existingReview, PaymentStatus $expected, ?string $reason,
) {
    Event::fake([PaymentPaid::class]);
    $payment = app(CreatePaymentCharge::class)->handle(Order::factory()->create(['total' => 150_000]));
    $payment->update(['status' => $initial, 'expires_at' => $late ? now()->subMinute() : now()->addHour()]);
    if ($existingReview) {
        ReconciliationItem::query()->create([
            'payment_id' => $payment->id, 'provider' => 'mock',
            'reason' => ReconciliationItem::REASON_AMOUNT_MISMATCH, 'status' => ReconciliationItem::STATUS_OPEN,
        ]);
    }
    $event = PaymentEvent::query()->create([
        'provider' => 'mock', 'provider_event_id' => 'verified-payment-example',
        'provider_ref' => $payment->provider_ref, 'event_type' => 'paid',
        'amount' => $amount, 'occurred_at' => now(), 'payload' => [], 'status' => PaymentEvent::STATUS_RECEIVED,
    ]);

    (new ProcessPaymentEvent($event->id))->handle(app(AuditLog::class));

    expect($payment->fresh()->status)->toBe($expected);
    Event::assertNotDispatched(PaymentPaid::class);
    if ($reason !== null) {
        $this->assertDatabaseHas('reconciliation_items', ['payment_event_id' => $event->id, 'reason' => $reason]);
    }
})->with([
    'late pending' => [PaymentStatus::Pending, 150_000, true, false, PaymentStatus::UnderReview, ReconciliationItem::REASON_LATE_PAYMENT],
    'mismatch after paid' => [PaymentStatus::Paid, 140_000, false, false, PaymentStatus::Paid, ReconciliationItem::REASON_AMOUNT_MISMATCH],
    'unresolved mismatch' => [PaymentStatus::UnderReview, 150_000, false, true, PaymentStatus::UnderReview, null],
]);

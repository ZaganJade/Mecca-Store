<?php

namespace App\Modules\Payment\Jobs;

use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Administration\Contracts\JobFailureReference;
use App\Modules\Order\Contracts\PaymentOrderLookup;
use App\Modules\Order\Domain\OrderStatus;
use App\Modules\Payment\Domain\Events\PaymentExpired;
use App\Modules\Payment\Domain\Events\PaymentFailed;
use App\Modules\Payment\Domain\Events\PaymentPaid;
use App\Modules\Payment\Domain\Exceptions\InvalidPaymentTransition;
use App\Modules\Payment\Domain\Payment;
use App\Modules\Payment\Domain\PaymentEvent;
use App\Modules\Payment\Domain\PaymentStatus;
use App\Modules\Payment\Domain\ReconciliationItem;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

final class ProcessPaymentEvent implements JobFailureReference, ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $paymentEventId,
    ) {}

    public function failureReference(): array
    {
        return ['type' => 'payment_event', 'id' => $this->paymentEventId];
    }

    public function handle(AuditLog $auditLog, ?PaymentOrderLookup $orders = null): void
    {
        $orders ??= app(PaymentOrderLookup::class);

        DB::transaction(function () use ($auditLog, $orders): void {
            /** @var PaymentEvent|null $event */
            $event = PaymentEvent::query()
                ->lockForUpdate()
                ->find($this->paymentEventId);

            if ($event === null || $event->status !== PaymentEvent::STATUS_RECEIVED) {
                return;
            }

            /** @var Payment|null $payment */
            $payment = Payment::query()
                ->where('provider', $event->provider)
                ->where('provider_ref', $event->provider_ref)
                ->lockForUpdate()
                ->first();

            if ($payment === null) {
                ReconciliationItem::query()->create([
                    'payment_id' => null,
                    'payment_event_id' => $event->id,
                    'provider' => $event->provider,
                    'provider_ref' => $event->provider_ref,
                    'reason' => ReconciliationItem::REASON_REFERENCE_NOT_FOUND,
                    'expected_amount' => null,
                    'received_amount' => $event->amount,
                    'status' => ReconciliationItem::STATUS_OPEN,
                    'notes' => 'Webhook provider_ref tidak ditemukan di tabel payments.',
                ]);

                $auditLog->record(
                    actorId: null,
                    actorRole: 'system',
                    action: 'payment.webhook_reference_not_found',
                    objectType: 'payment_event',
                    objectId: (string) $event->id,
                    before: null,
                    after: [
                        'provider' => $event->provider,
                        'provider_event_id' => $event->provider_event_id,
                        'provider_ref' => $event->provider_ref,
                        'amount' => $event->amount,
                    ],
                    reason: 'Referensi pembayaran tidak ditemukan.',
                    ipAddress: null,
                    reference: $event->provider_ref,
                );

                $this->markEventProcessed($event);

                return;
            }

            if ($event->amount !== null && $payment->amount !== $event->amount) {
                $before = ['status' => $payment->status->value];

                if ($payment->canTransitionTo(PaymentStatus::UnderReview)) {
                    $payment->transitionTo(PaymentStatus::UnderReview, 'Amount webhook tidak cocok.');
                    $payment->save();
                }

                ReconciliationItem::query()->create([
                    'payment_id' => $payment->id,
                    'payment_event_id' => $event->id,
                    'provider' => $event->provider,
                    'provider_ref' => $event->provider_ref,
                    'reason' => ReconciliationItem::REASON_AMOUNT_MISMATCH,
                    'expected_amount' => $payment->amount,
                    'received_amount' => $event->amount,
                    'status' => ReconciliationItem::STATUS_OPEN,
                    'notes' => sprintf(
                        'Nominal webhook (%d) tidak sama dengan nominal payment (%d).',
                        $event->amount,
                        $payment->amount,
                    ),
                ]);

                $auditLog->record(
                    actorId: null,
                    actorRole: 'system',
                    action: 'payment.webhook_amount_mismatch',
                    objectType: 'payment',
                    objectId: (string) $payment->id,
                    before: $before,
                    after: [
                        'status' => $payment->status->value,
                        'expected_amount' => $payment->amount,
                        'received_amount' => $event->amount,
                    ],
                    reason: 'Nominal webhook tidak cocok; ditandai under_review.',
                    ipAddress: null,
                    reference: $event->provider_ref,
                );

                $this->markEventProcessed($event);

                return;
            }

            $targetStatus = PaymentStatus::tryFrom($event->event_type);

            if ($targetStatus === null || $payment->status === $targetStatus) {
                $event->status = PaymentEvent::STATUS_IGNORED;
                $event->processed_at = CarbonImmutable::now();
                $event->save();

                return;
            }

            if ($payment->status === PaymentStatus::UnderReview && ReconciliationItem::query()
                ->where('payment_id', $payment->id)
                ->where('status', ReconciliationItem::STATUS_OPEN)
                ->exists()) {
                $event->status = PaymentEvent::STATUS_IGNORED;
                $event->processed_at = CarbonImmutable::now();
                $event->error_message = 'Masih ada rekonsiliasi terbuka.';
                $event->save();

                return;
            }

            $before = ['status' => $payment->status->value];

            if ($targetStatus === PaymentStatus::Paid) {
                $occurredAt = $event->occurred_at ?? CarbonImmutable::now();
                $late = $payment->expires_at !== null && $occurredAt->greaterThanOrEqualTo($payment->expires_at);
                // AC-6.4: order yang sudah ditutup tidak boleh hidup lagi walau payment-nya belum kedaluwarsa.
                $orderStatus = $orders->find($payment->order_id, forUpdate: true)?->status;
                $orderClosed = in_array($orderStatus, [OrderStatus::Cancelled, OrderStatus::Expired], true);
                if ($late || $orderClosed || ! $payment->canTransitionTo(PaymentStatus::Paid)) {
                    if ($payment->canTransitionTo(PaymentStatus::UnderReview)) {
                        $payment->transitionTo(PaymentStatus::UnderReview, 'Konfirmasi pembayaran perlu direkonsiliasi.');
                        $payment->save();
                    }

                    ReconciliationItem::query()->create([
                        'payment_id' => $payment->id,
                        'payment_event_id' => $event->id,
                        'provider' => $event->provider,
                        'provider_ref' => $event->provider_ref,
                        'reason' => ReconciliationItem::REASON_LATE_PAYMENT,
                        'expected_amount' => $payment->amount,
                        'received_amount' => $event->amount,
                        'status' => ReconciliationItem::STATUS_OPEN,
                        'notes' => $orderClosed
                            ? sprintf('Pembayaran diterima setelah order berstatus %s.', $orderStatus->value)
                            : 'Pembayaran diterima setelah payment berstatus expired.',
                    ]);

                    $auditLog->record(
                        actorId: null,
                        actorRole: 'system',
                        action: 'payment.webhook_late_payment',
                        objectType: 'payment',
                        objectId: (string) $payment->id,
                        before: $before,
                        after: ['status' => $payment->status->value],
                        reason: 'Late payment masuk under_review.',
                        ipAddress: null,
                        reference: $event->provider_ref,
                    );

                    $this->markEventProcessed($event);

                    return;
                }

                $payment->transitionTo(PaymentStatus::Paid);
                $payment->paid_at = $occurredAt;
                $payment->save();

                $auditLog->record(
                    actorId: null,
                    actorRole: 'system',
                    action: 'payment.paid',
                    objectType: 'payment',
                    objectId: (string) $payment->id,
                    before: $before,
                    after: [
                        'status' => $payment->status->value,
                        'amount' => $payment->amount,
                        'provider_event_id' => $event->provider_event_id,
                    ],
                    reason: null,
                    ipAddress: null,
                    reference: $event->provider_ref,
                );

                PaymentPaid::dispatch(
                    eventId: $event->provider_event_id,
                    orderId: $payment->order_id,
                    amount: $payment->amount,
                    occurredAt: $occurredAt,
                );

                $this->markEventProcessed($event);

                return;
            }

            try {
                $reason = sprintf('Webhook status %s dari %s.', $targetStatus->value, $event->provider);
                $payment->transitionTo($targetStatus, $reason);
                $payment->save();
            } catch (InvalidPaymentTransition $e) {
                $event->status = PaymentEvent::STATUS_IGNORED;
                $event->processed_at = CarbonImmutable::now();
                $event->error_message = $e->getMessage();
                $event->save();

                return;
            }

            $auditLog->record(
                actorId: null,
                actorRole: 'system',
                action: 'payment.'.$targetStatus->value,
                objectType: 'payment',
                objectId: (string) $payment->id,
                before: $before,
                after: [
                    'status' => $payment->status->value,
                    'provider_event_id' => $event->provider_event_id,
                ],
                reason: $payment->failure_reason,
                ipAddress: null,
                reference: $event->provider_ref,
            );

            if ($targetStatus === PaymentStatus::Failed) {
                PaymentFailed::dispatch(
                    eventId: $event->provider_event_id,
                    orderId: $payment->order_id,
                    amount: $payment->amount,
                    occurredAt: $event->occurred_at ?? CarbonImmutable::now(),
                    reason: $payment->failure_reason,
                );
            }

            if ($targetStatus === PaymentStatus::Expired) {
                PaymentExpired::dispatch(
                    eventId: $event->provider_event_id,
                    orderId: $payment->order_id,
                    amount: $payment->amount,
                    occurredAt: $event->occurred_at ?? CarbonImmutable::now(),
                );
            }

            $this->markEventProcessed($event);
        });
    }

    private function markEventProcessed(PaymentEvent $event): void
    {
        $event->status = PaymentEvent::STATUS_PROCESSED;
        $event->processed_at = CarbonImmutable::now();
        $event->save();
    }
}

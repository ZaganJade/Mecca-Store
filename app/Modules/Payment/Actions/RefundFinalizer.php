<?php

namespace App\Modules\Payment\Actions;

use App\Models\User;
use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Payment\Contracts\Data\RefundResult;
use App\Modules\Payment\Domain\Events\RefundFailed;
use App\Modules\Payment\Domain\Events\RefundSucceeded;
use App\Modules\Payment\Domain\Payment;
use App\Modules\Payment\Domain\PaymentStatus;
use App\Modules\Payment\Domain\ReconciliationItem;
use App\Modules\Payment\Domain\Refund;
use App\Modules\Payment\Domain\RefundStatus;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class RefundFinalizer
{
    public function __construct(
        private readonly AuditLog $audit,
    ) {}

    public function applyGatewayResult(
        int $refundId,
        RefundResult $result,
        ?User $actor = null,
    ): Refund {
        $normalizedStatus = strtolower(trim($result->status));

        if ($normalizedStatus === 'succeeded') {
            return $this->markSucceeded(
                refundId: $refundId,
                providerRefundRef: $result->providerRefundRef,
                manualTransferReference: null,
                actor: $actor,
                auditAction: 'refund.succeeded',
            );
        }

        if ($normalizedStatus === 'processing') {
            return DB::transaction(function () use ($refundId, $result): Refund {
                $refund = Refund::query()->whereKey($refundId)->lockForUpdate()->firstOrFail();

                if ($result->providerRefundRef !== '' && $refund->provider_refund_ref === null) {
                    $refund->provider_refund_ref = $result->providerRefundRef;
                    $refund->save();
                }

                return $refund->refresh();
            }, 3);
        }

        return $this->markFailed(
            refundId: $refundId,
            failureReason: 'Provider mengembalikan status refund gagal (failed).',
            providerRefundRef: $result->providerRefundRef !== '' ? $result->providerRefundRef : null,
            actor: $actor,
        );
    }

    public function markSucceeded(
        int $refundId,
        ?string $providerRefundRef,
        ?string $manualTransferReference,
        ?User $actor,
        string $auditAction = 'refund.succeeded',
        ?string $notes = null,
    ): Refund {
        return DB::transaction(function () use (
            $refundId,
            $providerRefundRef, $manualTransferReference,
            $actor, $auditAction,
            $notes,
        ): Refund {
            $refund = Refund::query()->whereKey($refundId)->lockForUpdate()->firstOrFail();
            $payment = Payment::query()->whereKey($refund->payment_id)->lockForUpdate()->firstOrFail();

            if ($refund->status === RefundStatus::Succeeded) {
                return $refund;
            }

            $before = [
                'status' => $refund->status->value,
                'payment_status' => $payment->status->value,
                'payment_refunded_amount' => $payment->refunded_amount,
            ];

            $refund->transitionTo(RefundStatus::Succeeded);

            if ($providerRefundRef !== null && $providerRefundRef !== '') {
                $refund->provider_refund_ref = $providerRefundRef;
            }

            if ($manualTransferReference !== null && $manualTransferReference !== '') {
                $refund->manual_transfer_reference = $manualTransferReference;
            }

            $refund->save();

            $totalSucceeded = (int) Refund::query()
                ->where('payment_id', $payment->id)
                ->where('status', RefundStatus::Succeeded->value)
                ->sum('amount');

            $payment->refunded_amount = min($payment->amount, max($payment->refunded_amount, $totalSucceeded));

            $targetPaymentStatus = $payment->refunded_amount >= $payment->amount
                ? PaymentStatus::Refunded
                : PaymentStatus::PartiallyRefunded;

            if ($payment->status !== PaymentStatus::Refunded) {
                $payment->transitionTo($targetPaymentStatus);
            }

            $payment->save();

            if ($refund->reconciliation_item_id !== null) {
                $reconciliation = ReconciliationItem::query()
                    ->whereKey($refund->reconciliation_item_id)
                    ->lockForUpdate()
                    ->first();

                if ($reconciliation !== null && $reconciliation->status !== ReconciliationItem::STATUS_RESOLVED) {
                    $reconciliation->status = ReconciliationItem::STATUS_RESOLVED;
                    $reconciliation->received_amount = $refund->amount;
                    $reconciliation->resolved_by = $actor?->id;
                    $reconciliation->resolved_at = CarbonImmutable::now();
                    $reconciliation->notes = trim(($reconciliation->notes ? $reconciliation->notes."\n" : '').'Diselesaikan setelah refund berhasil diproses.');
                    $reconciliation->save();
                }
            }

            $this->audit->record(
                actorId: $actor?->id,
                actorRole: $actor !== null ? (string) $actor->role->value : 'system',
                action: $auditAction,
                objectType: 'refund',
                objectId: (string) $refund->id,
                before: $before,
                after: [
                    'status' => $refund->status->value,
                    'provider_refund_ref' => $refund->provider_refund_ref,
                    'manual_transfer_reference' => $refund->manual_transfer_reference,
                    'payment_status' => $payment->status->value,
                    'payment_refunded_amount' => $payment->refunded_amount,
                ],
                reason: $notes ?? $refund->reason,
                reference: $refund->refund_number,
            );

            RefundSucceeded::dispatch(
                eventId: (string) Str::ulid(),
                refundId: $refund->id,
                refundNumber: $refund->refund_number,
                paymentId: $payment->id,
                orderId: $payment->order_id,
                returnId: $refund->return_id,
                returnNumber: $refund->return_number,
                amount: $refund->amount,
                channel: $refund->channel->value,
                occurredAt: CarbonImmutable::now(),
            );

            return $refund->refresh();
        }, 3);
    }

    public function markFailed(
        int $refundId,
        string $failureReason,
        ?string $providerRefundRef = null,
        ?User $actor = null,
    ): Refund {
        return DB::transaction(function () use ($refundId, $failureReason, $providerRefundRef, $actor): Refund {
            $refund = Refund::query()->whereKey($refundId)->lockForUpdate()->firstOrFail();
            $payment = Payment::query()->whereKey($refund->payment_id)->lockForUpdate()->firstOrFail();

            $before = [
                'status' => $refund->status->value,
                'reconciliation_item_id' => $refund->reconciliation_item_id,
            ];

            $refund->transitionTo(RefundStatus::Failed, $failureReason);

            if ($providerRefundRef !== null && $providerRefundRef !== '') {
                $refund->provider_refund_ref = $providerRefundRef;
            }

            $reconciliation = $refund->reconciliation_item_id !== null
                ? ReconciliationItem::query()->whereKey($refund->reconciliation_item_id)->lockForUpdate()->first()
                : null;

            $noteLine = "Refund {$refund->refund_number} (key: {$refund->idempotency_key}) gagal pada percobaan #{$refund->attempt_count}: {$failureReason}";

            if ($reconciliation !== null) {
                $reconciliation->status = ReconciliationItem::STATUS_OPEN;
                $reconciliation->provider_ref = $providerRefundRef ?? $reconciliation->provider_ref ?? $payment->provider_ref;
                $reconciliation->expected_amount = $refund->amount;
                $reconciliation->received_amount = 0;
                $reconciliation->notes = trim(($reconciliation->notes ? $reconciliation->notes."\n" : '').$noteLine);
                $reconciliation->resolved_by = null;
                $reconciliation->resolved_at = null;
                $reconciliation->save();
            } else {
                $reconciliation = ReconciliationItem::query()->create([
                    'payment_id' => $payment->id,
                    'payment_event_id' => null,
                    'provider' => $refund->provider,
                    'provider_ref' => $providerRefundRef ?? $payment->provider_ref ?? $refund->refund_number,
                    'reason' => ReconciliationItem::REASON_REFUND_FAILED,
                    'expected_amount' => $refund->amount,
                    'received_amount' => 0,
                    'status' => ReconciliationItem::STATUS_OPEN,
                    'notes' => $noteLine,
                ]);
            }

            $refund->reconciliation_item_id = $reconciliation->id;
            $refund->save();

            $this->audit->record(
                actorId: $actor?->id,
                actorRole: $actor !== null ? (string) $actor->role->value : 'system',
                action: 'refund.failed',
                objectType: 'refund',
                objectId: (string) $refund->id,
                before: $before,
                after: [
                    'status' => $refund->status->value,
                    'failure_reason' => $failureReason,
                    'reconciliation_item_id' => $reconciliation->id,
                ],
                reason: $failureReason,
                reference: $refund->refund_number,
            );

            RefundFailed::dispatch(
                eventId: (string) Str::ulid(),
                refundId: $refund->id,
                refundNumber: $refund->refund_number,
                paymentId: $payment->id,
                orderId: $payment->order_id,
                returnId: $refund->return_id,
                returnNumber: $refund->return_number,
                amount: $refund->amount,
                reconciliationItemId: $reconciliation->id,
                failureReason: $failureReason,
                occurredAt: CarbonImmutable::now(),
            );

            return $refund->refresh();
        }, 3);
    }
}

<?php

namespace App\Modules\Payment\Actions;

use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Identity\Contracts\IdentityAbilities;
use App\Modules\Order\Contracts\PaymentOrderLookup;
use App\Modules\Order\Domain\OrderStatus;
use App\Modules\Payment\Domain\Events\PaymentPaid;
use App\Modules\Payment\Domain\Payment;
use App\Modules\Payment\Domain\PaymentStatus;
use App\Modules\Payment\Domain\ReconciliationItem;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Owner menyelesaikan item rekonsiliasi payment online (AC-6.5, AKS-05).
 *
 * `markPaid` = manual paid: payment under_review → paid lalu `PaymentPaid`,
 * hanya bila order masih menunggu pembayaran. Tanpa `markPaid` item ditutup
 * dan status payment tidak berubah (mis. dana akan dikembalikan lewat refund).
 * Keduanya wajib alasan dan tercatat di activity log. Selisih COD tetap lewat
 * `ReconcileCodDiscrepancy`.
 */
final class ResolveReconciliationItem
{
    public function __construct(
        private readonly AuditLog $auditLog,
        private readonly PaymentOrderLookup $orders,
    ) {}

    public function handle(
        int $itemId,
        bool $markPaid,
        string $reason,
        int $actorId,
        string $actorRole,
        ?string $ipAddress = null,
    ): ReconciliationItem {
        Gate::authorize(IdentityAbilities::OWNER_ONLY);

        $reason = trim($reason);
        if ($reason === '') {
            throw new InvalidArgumentException('Alasan penyelesaian wajib diisi.');
        }

        return DB::transaction(function () use ($itemId, $markPaid, $reason, $actorId, $actorRole, $ipAddress): ReconciliationItem {
            $item = ReconciliationItem::query()->lockForUpdate()->findOrFail($itemId);

            if ($item->status !== ReconciliationItem::STATUS_OPEN) {
                throw new DomainException('Item rekonsiliasi ini sudah diselesaikan.');
            }

            if ($item->reason === ReconciliationItem::REASON_COD_DISCREPANCY) {
                throw new DomainException('Selisih COD diselesaikan dari halaman settlement COD.');
            }

            $now = CarbonImmutable::now();
            $payment = $markPaid ? $this->markPaid($item, $reason, $actorId, $actorRole, $ipAddress, $now) : null;

            $item->forceFill([
                'status' => ReconciliationItem::STATUS_RESOLVED,
                'notes' => $reason,
                'resolved_by' => $actorId,
                'resolved_at' => $now,
            ])->save();

            $this->auditLog->record(
                actorId: $actorId,
                actorRole: $actorRole,
                action: 'payment.reconciliation_resolved',
                objectType: 'reconciliation_item',
                objectId: (string) $item->id,
                before: ['status' => ReconciliationItem::STATUS_OPEN],
                after: ['status' => $item->status, 'payment_status' => $payment?->status->value],
                reason: $reason,
                ipAddress: $ipAddress,
                reference: $item->provider_ref,
            );

            return $item;
        });
    }

    private function markPaid(
        ReconciliationItem $item,
        string $reason,
        int $actorId,
        string $actorRole,
        ?string $ipAddress,
        CarbonImmutable $now,
    ): Payment {
        $payment = $item->payment_id === null ? null : Payment::query()->lockForUpdate()->find($item->payment_id);

        if ($payment === null || $payment->status !== PaymentStatus::UnderReview) {
            throw new DomainException('Hanya payment berstatus under_review yang dapat ditandai paid manual.');
        }

        if ($this->orders->find($payment->order_id, forUpdate: true)?->status !== OrderStatus::PendingPayment) {
            throw new DomainException('Order sudah ditutup; selesaikan selisih tanpa menandai paid (mis. lewat refund).');
        }

        $payment->transitionTo(PaymentStatus::Paid);
        $payment->paid_at = $now;
        $payment->save();

        $this->auditLog->record(
            actorId: $actorId,
            actorRole: $actorRole,
            action: 'payment.manual_paid',
            objectType: 'payment',
            objectId: (string) $payment->id,
            before: ['status' => PaymentStatus::UnderReview->value],
            after: ['status' => $payment->status->value, 'amount' => $payment->amount],
            reason: $reason,
            ipAddress: $ipAddress,
            reference: $payment->provider_ref,
        );

        PaymentPaid::dispatch(
            eventId: (string) Str::ulid(),
            orderId: $payment->order_id,
            amount: $payment->amount,
            occurredAt: $now,
        );

        return $payment;
    }
}

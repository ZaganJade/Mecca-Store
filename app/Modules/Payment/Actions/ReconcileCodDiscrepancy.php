<?php

namespace App\Modules\Payment\Actions;

use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Administration\Contracts\Settings;
use App\Modules\Identity\Infrastructure\IdentityGates;
use App\Modules\Payment\Domain\CodSettlement;
use App\Modules\Payment\Domain\CodSettlementStatus;
use App\Modules\Payment\Domain\Events\CodSettled;
use App\Modules\Payment\Domain\Events\PaymentPaid;
use App\Modules\Payment\Domain\Exceptions\InvalidCodSettlementTransition;
use App\Modules\Payment\Domain\Payment;
use App\Modules\Payment\Domain\PaymentStatus;
use App\Modules\Payment\Domain\ReconciliationItem;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use InvalidArgumentException;

final class ReconcileCodDiscrepancy
{
    public function __construct(
        private readonly AuditLog $auditLog,
        private readonly Settings $settings,
    ) {}

    public function handle(
        int $codSettlementId,
        int $reconciledAmount,
        string $reconciliationNotes,
        bool $fundsConfirmed,
        ?string $settlementReference = null,
        ?int $actorId = null,
        string $actorRole = 'admin',
        ?string $ipAddress = null,
    ): CodSettlement {
        Gate::authorize(IdentityGates::OWNER_ONLY);
        if (! $fundsConfirmed) {
            throw new InvalidCodSettlementTransition('Penerimaan dana harus dikonfirmasi sebelum rekonsiliasi.');
        }

        $notes = trim($reconciliationNotes);
        if ($notes === '') {
            throw new InvalidArgumentException('Catatan rekonsiliasi wajib diisi.');
        }

        return DB::transaction(function () use ($codSettlementId, $reconciledAmount, $notes, $settlementReference, $actorId, $actorRole, $ipAddress): CodSettlement {
            /** @var CodSettlement $settlement */
            $settlement = CodSettlement::query()->lockForUpdate()->findOrFail($codSettlementId);
            /** @var Payment $payment */
            $payment = Payment::query()->lockForUpdate()->findOrFail($settlement->payment_id);
            if ($settlement->status !== CodSettlementStatus::Discrepancy) {
                throw new InvalidCodSettlementTransition(
                    sprintf('Rekonsiliasi hanya berlaku untuk status [discrepancy], bukan [%s].', $settlement->status->value),
                );
            }

            $before = [
                'status' => $settlement->status->value,
                'payment_status' => $payment->status->value,
                'settled_amount' => $settlement->settled_amount,
            ];

            $now = CarbonImmutable::now();
            $tolerance = max(0, (int) ($this->settings->get('cod.settlement_tolerance', 0) ?? 0));
            if ($reconciledAmount <= 0 || abs($reconciledAmount - $settlement->expected_amount) > $tolerance) {
                throw new InvalidCodSettlementTransition('Setoran rekonsiliasi harus positif dan sesuai toleransi nominal COD.');
            }
            $finalAmount = $reconciledAmount;

            $settlement->transitionTo(CodSettlementStatus::Settled);
            $settlement->settled_amount = $finalAmount;
            $settlement->discrepancy_amount = $finalAmount - $settlement->expected_amount;
            if ($settlementReference !== null && trim($settlementReference) !== '') {
                $settlement->settlement_reference = trim($settlementReference);
            }
            $settlement->reconciliation_notes = $notes;
            $settlement->reconciled_by = $actorId;
            $settlement->reconciled_at = $now;
            $settlement->settled_at = $now;
            $settlement->save();

            $payment->transitionTo(PaymentStatus::Paid);
            $payment->paid_at = $now;
            $payment->save();

            ReconciliationItem::query()
                ->where('payment_id', $payment->id)
                ->where('reason', ReconciliationItem::REASON_COD_DISCREPANCY)
                ->where('status', ReconciliationItem::STATUS_OPEN)
                ->update([
                    'status' => ReconciliationItem::STATUS_RESOLVED,
                    'notes' => $notes,
                    'resolved_by' => $actorId,
                    'resolved_at' => $now,
                ]);

            $eventId = Str::uuid()->toString();

            $this->auditLog->record(
                actorId: $actorId,
                actorRole: $actorRole,
                action: 'payment.cod_discrepancy_reconciled',
                objectType: 'cod_settlement',
                objectId: (string) $settlement->id,
                before: $before,
                after: [
                    'status' => $settlement->status->value,
                    'payment_status' => $payment->status->value,
                    'settled_amount' => $settlement->settled_amount,
                    'discrepancy_amount' => $settlement->discrepancy_amount,
                ],
                reason: $notes,
                ipAddress: $ipAddress,
                reference: $settlement->settlement_reference ?? $payment->provider_ref,
            );

            CodSettled::dispatch(
                eventId: $eventId,
                codSettlementId: $settlement->id,
                paymentId: $payment->id,
                orderId: $payment->order_id,
                expectedAmount: $settlement->expected_amount,
                settledAmount: $finalAmount,
                occurredAt: $now,
            );

            PaymentPaid::dispatch(
                eventId: $eventId,
                orderId: $payment->order_id,
                amount: $payment->amount,
                occurredAt: $now,
            );

            return $settlement;
        });
    }
}

<?php

namespace App\Modules\Payment\Actions;

use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Administration\Contracts\Settings;
use App\Modules\Payment\Domain\CodSettlement;
use App\Modules\Payment\Domain\CodSettlementStatus;
use App\Modules\Payment\Domain\Events\CodDiscrepancyFound;
use App\Modules\Payment\Domain\Events\CodSettled;
use App\Modules\Payment\Domain\Events\PaymentPaid;
use App\Modules\Payment\Domain\Exceptions\InvalidCodSettlementTransition;
use App\Modules\Payment\Domain\Payment;
use App\Modules\Payment\Domain\PaymentStatus;
use App\Modules\Payment\Domain\ReconciliationItem;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class RecordCodSettlement
{
    public function __construct(
        private readonly Settings $settings,
        private readonly AuditLog $auditLog,
    ) {}

    public function handle(
        int $codSettlementId,
        int $receivedAmount,
        bool $remitted,
        ?string $settlementReference = null,
        ?string $reason = null,
        ?int $actorId = null,
        string $actorRole = 'admin',
        ?string $ipAddress = null,
    ): CodSettlement {
        return DB::transaction(function () use ($codSettlementId, $receivedAmount, $remitted, $settlementReference, $reason, $actorId, $actorRole, $ipAddress): CodSettlement {
            /** @var CodSettlement $settlement */
            $settlement = CodSettlement::query()->lockForUpdate()->findOrFail($codSettlementId);
            /** @var Payment $payment */
            $payment = Payment::query()->lockForUpdate()->findOrFail($settlement->payment_id);
            if ($settlement->status !== CodSettlementStatus::Collected) {
                throw new InvalidCodSettlementTransition(
                    $settlement->status === CodSettlementStatus::Discrepancy
                    ? 'Status discrepancy hanya dapat di-settle melalui proses rekonsiliasi.'
                    : sprintf('Setoran COD hanya dapat dicatat dari status [collected], bukan [%s].', $settlement->status->value),
                );
            }

            $tolerance = max(0, (int) ($this->settings->get('cod.settlement_tolerance', 0) ?? 0));
            $effectiveReceived = $remitted ? max(0, $receivedAmount) : 0;
            $discrepancyAmount = $effectiveReceived - $settlement->expected_amount;
            $isDiscrepancy = ! $remitted || $effectiveReceived <= 0 || abs($discrepancyAmount) > $tolerance;

            $before = [
                'status' => $settlement->status->value,
                'payment_status' => $payment->status->value,
            ];
            $now = CarbonImmutable::now();

            if ($isDiscrepancy) {
                $discrepancyReason = $reason !== null && trim($reason) !== ''
                    ? trim($reason)
                    : (! $remitted
                        ? 'Dana COD belum disetor oleh kurir.'
                        : sprintf(
                            'Selisih setoran COD (%d) melebihi toleransi (%d).',
                            abs($discrepancyAmount),
                            $tolerance,
                        ));

                $settlement->transitionTo(CodSettlementStatus::Discrepancy);
                $settlement->settled_amount = $effectiveReceived;
                $settlement->discrepancy_amount = $discrepancyAmount;
                $settlement->settlement_reference = $settlementReference;
                $settlement->discrepancy_reason = $discrepancyReason;
                $settlement->recorded_by = $actorId;
                $settlement->save();

                if ($payment->status !== PaymentStatus::UnderReview) {
                    $payment->transitionTo(PaymentStatus::UnderReview, $discrepancyReason);
                    $payment->save();
                }

                ReconciliationItem::query()->create([
                    'payment_id' => $payment->id,
                    'payment_event_id' => null,
                    'provider' => $payment->provider,
                    'provider_ref' => $payment->provider_ref,
                    'reason' => ReconciliationItem::REASON_COD_DISCREPANCY,
                    'expected_amount' => $settlement->expected_amount,
                    'received_amount' => $effectiveReceived,
                    'status' => ReconciliationItem::STATUS_OPEN,
                    'notes' => $discrepancyReason,
                ]);

                $this->auditLog->record(
                    actorId: $actorId,
                    actorRole: $actorRole,
                    action: 'payment.cod_discrepancy_found',
                    objectType: 'cod_settlement',
                    objectId: (string) $settlement->id,
                    before: $before,
                    after: [
                        'status' => $settlement->status->value,
                        'payment_status' => $payment->status->value,
                        'expected_amount' => $settlement->expected_amount,
                        'settled_amount' => $effectiveReceived,
                        'discrepancy_amount' => $discrepancyAmount,
                    ],
                    reason: $discrepancyReason,
                    ipAddress: $ipAddress,
                    reference: $settlementReference ?? $payment->provider_ref,
                );

                CodDiscrepancyFound::dispatch(
                    eventId: Str::uuid()->toString(),
                    codSettlementId: $settlement->id,
                    paymentId: $payment->id,
                    orderId: $payment->order_id,
                    expectedAmount: $settlement->expected_amount,
                    settledAmount: $effectiveReceived,
                    discrepancyAmount: $discrepancyAmount,
                    reason: $discrepancyReason,
                    occurredAt: $now,
                );

                return $settlement;
            }

            $settlement->transitionTo(CodSettlementStatus::Settled);
            $settlement->settled_amount = $effectiveReceived;
            $settlement->discrepancy_amount = $discrepancyAmount;
            $settlement->settlement_reference = $settlementReference;
            $settlement->settled_at = $now;
            $settlement->recorded_by = $actorId;
            $settlement->save();

            $payment->transitionTo(PaymentStatus::Paid);
            $payment->paid_at = $now;
            $payment->save();

            $eventId = Str::uuid()->toString();

            $this->auditLog->record(
                actorId: $actorId,
                actorRole: $actorRole,
                action: 'payment.cod_settled',
                objectType: 'cod_settlement',
                objectId: (string) $settlement->id,
                before: $before,
                after: [
                    'status' => $settlement->status->value,
                    'payment_status' => $payment->status->value,
                    'expected_amount' => $settlement->expected_amount,
                    'settled_amount' => $effectiveReceived,
                    'discrepancy_amount' => $discrepancyAmount,
                ],
                reason: $reason,
                ipAddress: $ipAddress,
                reference: $settlementReference ?? $payment->provider_ref,
            );

            CodSettled::dispatch(
                eventId: $eventId,
                codSettlementId: $settlement->id,
                paymentId: $payment->id,
                orderId: $payment->order_id,
                expectedAmount: $settlement->expected_amount,
                settledAmount: $effectiveReceived,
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

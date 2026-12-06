<?php

namespace App\Modules\Payment\Actions;

use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Order\Contracts\PaymentOrderLookup;
use App\Modules\Order\Domain\OrderStatus;
use App\Modules\Payment\Domain\CodSettlement;
use App\Modules\Payment\Domain\CodSettlementStatus;
use App\Modules\Payment\Domain\Exceptions\InvalidCodSettlementTransition;
use App\Modules\Payment\Domain\Payment;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class MarkCodCollected
{
    public function __construct(
        private readonly AuditLog $auditLog,
        private readonly PaymentOrderLookup $orders,
    ) {}

    public function handle(
        int $codSettlementId,
        int $collectedAmount,
        ?int $actorId = null,
        string $actorRole = 'admin',
        ?string $ipAddress = null,
    ): CodSettlement {
        return DB::transaction(function () use ($codSettlementId, $collectedAmount, $actorId, $actorRole, $ipAddress): CodSettlement {
            $orderId = CodSettlement::query()->findOrFail($codSettlementId)->order_id;
            $order = $this->orders->find($orderId, forUpdate: true);
            if ($order?->status !== OrderStatus::Delivered || $collectedAmount < 0) {
                throw new InvalidCodSettlementTransition('Penagihan COD hanya dicatat setelah paket terkirim, dengan nominal yang diketahui.');
            }

            /** @var CodSettlement $settlement */
            $settlement = CodSettlement::query()->lockForUpdate()->findOrFail($codSettlementId);
            /** @var Payment $payment */
            $payment = Payment::query()->lockForUpdate()->findOrFail($settlement->payment_id);

            $before = [
                'status' => $settlement->status->value,
                'payment_status' => $payment->status->value,
            ];

            $settlement->transitionTo(CodSettlementStatus::Collected);
            $settlement->collected_amount = $collectedAmount;
            $settlement->collected_at = CarbonImmutable::now();
            $settlement->recorded_by = $actorId;
            $settlement->save();

            $this->auditLog->record(
                actorId: $actorId,
                actorRole: $actorRole,
                action: 'payment.cod_collected',
                objectType: 'cod_settlement',
                objectId: (string) $settlement->id,
                before: $before,
                after: [
                    'status' => $settlement->status->value,
                    'collected_amount' => $settlement->collected_amount,
                    'payment_status' => $payment->status->value,
                ],
                reason: 'Dana COD ditagih kurir saat paket delivered.',
                ipAddress: $ipAddress,
                reference: $payment->provider_ref,
            );

            return $settlement;
        });
    }
}

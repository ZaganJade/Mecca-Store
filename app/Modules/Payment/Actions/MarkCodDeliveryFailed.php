<?php

namespace App\Modules\Payment\Actions;

use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Order\Contracts\PaymentOrderLookup;
use App\Modules\Order\Domain\OrderStatus;
use App\Modules\Payment\Domain\CodSettlement;
use App\Modules\Payment\Domain\CodSettlementStatus;
use App\Modules\Payment\Domain\Events\PaymentFailed;
use App\Modules\Payment\Domain\Exceptions\InvalidCodSettlementTransition;
use App\Modules\Payment\Domain\Payment;
use App\Modules\Payment\Domain\PaymentStatus;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class MarkCodDeliveryFailed
{
    public function __construct(
        private readonly AuditLog $auditLog,
        private readonly PaymentOrderLookup $orders,
    ) {}

    public function handle(
        int $codSettlementId,
        string $reason,
        ?int $actorId = null,
        string $actorRole = 'admin',
        ?string $ipAddress = null,
    ): CodSettlement {
        return DB::transaction(function () use ($codSettlementId, $reason, $actorId, $actorRole, $ipAddress): CodSettlement {
            $orderId = CodSettlement::query()->findOrFail($codSettlementId)->order_id;
            $order = $this->orders->find($orderId, forUpdate: true);
            if (! in_array($order?->status, [OrderStatus::DeliveryFailed, OrderStatus::ReturningToSender, OrderStatus::ReturnedToSender], true)) {
                throw new InvalidCodSettlementTransition('Kegagalan COD memerlukan status order gagal kirim atau RTS.');
            }

            /** @var CodSettlement $settlement */
            $settlement = CodSettlement::query()->lockForUpdate()->findOrFail($codSettlementId);
            /** @var Payment $payment */
            $payment = Payment::query()->lockForUpdate()->findOrFail($settlement->payment_id);

            $before = [
                'status' => $settlement->status->value,
                'payment_status' => $payment->status->value,
            ];

            $settlement->transitionTo(CodSettlementStatus::Failed);
            $settlement->discrepancy_reason = $reason;
            $settlement->recorded_by = $actorId;
            $settlement->save();

            $payment->transitionTo(PaymentStatus::Failed, $reason);
            $payment->save();

            $now = CarbonImmutable::now();

            $this->auditLog->record(
                actorId: $actorId,
                actorRole: $actorRole,
                action: 'payment.cod_delivery_failed',
                objectType: 'cod_settlement',
                objectId: (string) $settlement->id,
                before: $before,
                after: [
                    'status' => $settlement->status->value,
                    'payment_status' => $payment->status->value,
                ],
                reason: $reason,
                ipAddress: $ipAddress,
                reference: $payment->provider_ref,
            );

            PaymentFailed::dispatch(
                eventId: Str::uuid()->toString(),
                orderId: $payment->order_id,
                amount: $payment->amount,
                occurredAt: $now,
                reason: $reason,
            );

            return $settlement;
        });
    }
}

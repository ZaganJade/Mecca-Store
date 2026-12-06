<?php

namespace App\Modules\Payment\Actions;

use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Order\Contracts\PaymentOrderLookup;
use App\Modules\Order\Domain\OrderStatus;
use App\Modules\Order\Domain\PaymentMethod;
use App\Modules\Payment\Domain\CodSettlement;
use App\Modules\Payment\Domain\CodSettlementStatus;
use App\Modules\Payment\Domain\Payment;
use App\Modules\Payment\Domain\PaymentStatus;
use Illuminate\Support\Facades\DB;

final class CreateCodSettlement
{
    public function __construct(
        private readonly AuditLog $auditLog,
        private readonly PaymentOrderLookup $orders,
    ) {}

    public function handle(
        int $orderId,
        ?string $courierCode = null,
        ?int $actorId = null,
        string $actorRole = 'system',
        ?string $ipAddress = null,
    ): ?CodSettlement {
        return DB::transaction(function () use ($orderId, $courierCode, $actorId, $actorRole, $ipAddress): ?CodSettlement {
            $order = $this->orders->find($orderId, forUpdate: true);
            if ($order === null || $order->method !== PaymentMethod::Cod || $order->total <= 0
                || in_array($order->status, [OrderStatus::Cancelled, OrderStatus::Expired], true)) {
                return null;
            }

            /** @var CodSettlement|null $existing */
            $existing = CodSettlement::query()
                ->where('order_id', $order->id)
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            $idempotencyKey = sprintf('cod-order-%d', $order->id);

            /** @var Payment $payment */
            $payment = Payment::query()->firstOrCreate(
                ['idempotency_key' => $idempotencyKey],
                [
                    'order_id' => $order->id,
                    'provider' => 'cod',
                    'method' => 'cod',
                    'status' => PaymentStatus::Pending,
                    'amount' => $order->total,
                    'refunded_amount' => 0,
                    'provider_ref' => sprintf('COD-%s', $order->number),
                ],
            );

            /** @var CodSettlement $settlement */
            $settlement = CodSettlement::query()->create([
                'payment_id' => $payment->id,
                'order_id' => $order->id,
                'courier_code' => $courierCode,
                'expected_amount' => $payment->amount,
                'discrepancy_amount' => 0,
                'status' => CodSettlementStatus::AwaitingCollection,
                'recorded_by' => $actorId,
            ]);

            $this->auditLog->record(
                actorId: $actorId,
                actorRole: $actorRole,
                action: 'payment.cod_created',
                objectType: 'cod_settlement',
                objectId: (string) $settlement->id,
                before: null,
                after: [
                    'status' => $settlement->status->value,
                    'payment_status' => $payment->status->value,
                    'expected_amount' => $settlement->expected_amount,
                ],
                reason: null,
                ipAddress: $ipAddress,
                reference: $payment->provider_ref,
            );

            return $settlement;
        });
    }
}

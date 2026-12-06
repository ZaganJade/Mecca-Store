<?php

namespace App\Modules\Payment\Listeners;

use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Order\Domain\PaymentMethod;
use App\Modules\Payment\Domain\CodSettlement;
use App\Modules\Payment\Domain\ReconciliationItem;
use App\Modules\Shipping\Domain\Events\ShipmentStatusChanged;
use App\Modules\Shipping\Domain\ShipmentStatus;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\DB;

final class OpenCodReconciliationOnDeliveryFailed implements ShouldQueue
{
    public int $tries = 3;

    public function __construct(
        private readonly AuditLog $auditLog,
    ) {}

    public function handle(ShipmentStatusChanged $event): void
    {
        if ($event->toStatus !== ShipmentStatus::Failed->value) {
            return;
        }

        DB::transaction(function () use ($event): void {
            /** @var CodSettlement|null $settlement */
            $settlement = CodSettlement::query()
                ->with('order')
                ->where('order_id', $event->orderId)
                ->lockForUpdate()
                ->first();

            if ($settlement === null || $settlement->order->payment_method !== PaymentMethod::Cod) {
                return;
            }

            $providerRef = sprintf('COD-RTS-%s', $settlement->order->order_number);

            $item = ReconciliationItem::query()->firstOrCreate(
                [
                    'payment_id' => $settlement->payment_id,
                    'provider' => 'cod',
                    'provider_ref' => $providerRef,
                    'reason' => ReconciliationItem::REASON_COD_DISCREPANCY,
                ],
                [
                    'expected_amount' => $settlement->expected_amount,
                    'received_amount' => 0,
                    'status' => ReconciliationItem::STATUS_OPEN,
                    'notes' => sprintf(
                        'Pengiriman COD gagal (%s). Menunggu proses RTS dan rekonsiliasi settlement.',
                        $event->reason ?? 'tanpa keterangan',
                    ),
                ],
            );

            if ($item->wasRecentlyCreated) {
                $this->auditLog->record(
                    actorId: null,
                    actorRole: 'system',
                    action: 'payment.cod_reconciliation_opened_for_rts',
                    objectType: 'reconciliation_item',
                    objectId: (string) $item->id,
                    before: null,
                    after: [
                        'order_id' => $event->orderId,
                        'cod_settlement_id' => $settlement->id,
                        'expected_amount' => $settlement->expected_amount,
                        'status' => $item->status,
                    ],
                    reason: $event->reason,
                    reference: $providerRef,
                );
            }
        });
    }
}

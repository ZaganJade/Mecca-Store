<?php

namespace App\Modules\Shipping\Actions;

use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Inventory\Contracts\StockReservations;
use App\Modules\Order\Contracts\OrderTransitions;
use App\Modules\Order\Domain\Actor;
use App\Modules\Order\Domain\Order;
use App\Modules\Order\Domain\OrderTransition;
use App\Modules\Order\Domain\PaymentMethod;
use App\Modules\Shipping\Domain\Events\ShipmentStatusChanged;
use App\Modules\Shipping\Domain\Exceptions\FulfillmentNotAllowed;
use App\Modules\Shipping\Domain\Shipment;
use App\Modules\Shipping\Domain\ShipmentStatus;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class HandoverShipment
{
    public function __construct(
        private readonly OrderTransitions $orderTransitions,
        private readonly AuditLog $auditLog,
        private readonly StockReservations $stockReservations,
    ) {}

    public function handle(
        Order $order,
        ?string $handoverNotes,
        Actor $actor,
        ?string $ipAddress = null,
    ): Shipment {
        return DB::transaction(function () use ($order, $handoverNotes, $actor, $ipAddress): Shipment {
            /** @var Shipment|null $shipment */
            $shipment = Shipment::query()
                ->where('order_id', $order->id)
                ->lockForUpdate()
                ->first();

            if ($shipment === null) {
                throw FulfillmentNotAllowed::shipmentMissing($order->order_number);
            }

            if ($order->payment_method === PaymentMethod::Cod
                && ! $this->stockReservations->isCommitted($order->id)) {
                throw FulfillmentNotAllowed::codStockNotCommitted($order->order_number);
            }

            $before = [
                'order_status' => $order->status->value,
                'shipment_status' => $shipment->status->value,
            ];
            $fromStatus = $shipment->status->value;
            $now = CarbonImmutable::now();

            $updatedOrder = $this->orderTransitions->apply(
                orderId: $order->id,
                transition: OrderTransition::Ship,
                actor: $actor,
                reason: $handoverNotes,
            );

            $shipment->transitionTo(ShipmentStatus::PickedUp);
            $shipment->handover_notes = $handoverNotes !== null && trim($handoverNotes) !== '' ? trim($handoverNotes) : null;
            $shipment->handed_over_at = $now;
            $shipment->handed_over_by = $actor->id;
            $shipment->save();

            $this->auditLog->record(
                actorId: $actor->id,
                actorRole: $actor->type->value,
                action: 'shipping.shipment_handed_over',
                objectType: 'shipment',
                objectId: (string) $shipment->id,
                before: $before,
                after: [
                    'order_status' => $updatedOrder->status->value,
                    'shipment_status' => $shipment->status->value,
                    'awb' => $shipment->awb,
                ],
                reason: $handoverNotes,
                ipAddress: $ipAddress,
                reference: $shipment->awb ?? $updatedOrder->order_number,
            );

            ShipmentStatusChanged::dispatch(
                eventId: (string) Str::ulid(),
                shipmentId: $shipment->id,
                orderId: $updatedOrder->id,
                fromStatus: $fromStatus,
                toStatus: $shipment->status->value,
                reason: $shipment->handover_notes,
                occurredAt: $now,
            );

            return $shipment;
        });
    }
}

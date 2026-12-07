<?php

namespace App\Modules\Shipping\Actions;

use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Order\Contracts\OrderTransitions;
use App\Modules\Order\Domain\Actor;
use App\Modules\Order\Domain\Order;
use App\Modules\Order\Domain\OrderTransition;
use App\Modules\Shipping\Domain\Events\ShipmentStatusChanged;
use App\Modules\Shipping\Domain\Exceptions\FulfillmentNotAllowed;
use App\Modules\Shipping\Domain\Shipment;
use App\Modules\Shipping\Domain\ShipmentStatus;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class RecordDeliveryOutcome
{
    public function __construct(
        private readonly OrderTransitions $orderTransitions,
        private readonly AuditLog $auditLog,
    ) {}

    public function deliver(Order $order, Actor $actor, ?string $notes = null, ?string $ipAddress = null): Shipment
    {
        return $this->transition(
            order: $order,
            orderTransition: OrderTransition::Deliver,
            shipmentTarget: ShipmentStatus::Delivered,
            auditAction: 'shipping.shipment_delivered',
            actor: $actor,
            reason: $notes,
            ipAddress: $ipAddress,
        );
    }

    public function failDelivery(Order $order, string $reason, Actor $actor, ?string $ipAddress = null): Shipment
    {
        return $this->transition(
            order: $order,
            orderTransition: OrderTransition::FailDelivery,
            shipmentTarget: ShipmentStatus::Failed,
            auditAction: 'shipping.shipment_delivery_failed',
            actor: $actor,
            reason: $reason,
            ipAddress: $ipAddress,
        );
    }

    public function reship(Order $order, ?string $notes, Actor $actor, ?string $ipAddress = null): Shipment
    {
        return $this->transition(
            order: $order,
            orderTransition: OrderTransition::Reship,
            shipmentTarget: ShipmentStatus::PickedUp,
            auditAction: 'shipping.shipment_reshipped',
            actor: $actor,
            reason: $notes,
            ipAddress: $ipAddress,
        );
    }

    public function returnToSender(Order $order, ?string $reason, Actor $actor, ?string $ipAddress = null): Shipment
    {
        return $this->transition(
            order: $order,
            orderTransition: OrderTransition::ReturnToSender,
            shipmentTarget: ShipmentStatus::ReturningToSender,
            auditAction: 'shipping.shipment_returning_to_sender',
            actor: $actor,
            reason: $reason,
            ipAddress: $ipAddress,
        );
    }

    public function receiveReturnedPackage(Order $order, ?string $notes, Actor $actor, ?string $ipAddress = null): Shipment
    {
        return $this->transition(
            order: $order,
            orderTransition: OrderTransition::ReceiveReturnedPackage,
            shipmentTarget: ShipmentStatus::ReturnedToSender,
            auditAction: 'shipping.shipment_returned_to_sender',
            actor: $actor,
            reason: $notes,
            ipAddress: $ipAddress,
        );
    }

    private function transition(
        Order $order,
        OrderTransition $orderTransition,
        ShipmentStatus $shipmentTarget,
        string $auditAction,
        Actor $actor,
        ?string $reason,
        ?string $ipAddress,
    ): Shipment {
        return DB::transaction(function () use (
            $order,
            $orderTransition,
            $shipmentTarget,
            $auditAction,
            $actor,
            $reason,
            $ipAddress,
        ): Shipment {
            /** @var Shipment|null $shipment */
            $shipment = Shipment::query()
                ->where('order_id', $order->id)
                ->lockForUpdate()
                ->first();

            if ($shipment === null) {
                throw FulfillmentNotAllowed::shipmentMissing($order->order_number);
            }

            $before = [
                'order_status' => $order->status->value,
                'shipment_status' => $shipment->status->value,
            ];
            $fromStatus = $shipment->status->value;
            $now = CarbonImmutable::now();

            $updatedOrder = $this->orderTransitions->apply(
                orderId: $order->id,
                transition: $orderTransition,
                actor: $actor,
                reason: $reason,
            );

            $shipment->transitionTo($shipmentTarget);

            if ($shipmentTarget === ShipmentStatus::Delivered) {
                $shipment->delivered_at = $now;
            } elseif ($shipmentTarget === ShipmentStatus::Failed) {
                $shipment->failed_at = $now;
                $shipment->failure_reason = $reason;
            } elseif ($shipmentTarget === ShipmentStatus::PickedUp) {
                $shipment->handed_over_at = $now;
                $shipment->handed_over_by = $actor->id;
            }

            $shipment->save();

            $this->auditLog->record(
                actorId: $actor->id,
                actorRole: $actor->type->value,
                action: $auditAction,
                objectType: 'shipment',
                objectId: (string) $shipment->id,
                before: $before,
                after: [
                    'order_status' => $updatedOrder->status->value,
                    'shipment_status' => $shipment->status->value,
                ],
                reason: $reason,
                ipAddress: $ipAddress,
                reference: $shipment->awb ?? $updatedOrder->order_number,
            );

            ShipmentStatusChanged::dispatch(
                eventId: (string) Str::ulid(),
                shipmentId: $shipment->id,
                orderId: $updatedOrder->id,
                fromStatus: $fromStatus,
                toStatus: $shipment->status->value,
                reason: $reason,
                occurredAt: $now,
            );

            return $shipment;
        });
    }
}

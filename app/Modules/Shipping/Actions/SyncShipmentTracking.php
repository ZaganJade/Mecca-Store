<?php

namespace App\Modules\Shipping\Actions;

use App\Modules\Order\Contracts\OrderTransitions;
use App\Modules\Order\Domain\Actor;
use App\Modules\Order\Domain\OrderStatus;
use App\Modules\Order\Domain\OrderTransition;
use App\Modules\Shipping\Contracts\TrackingPort;
use App\Modules\Shipping\Domain\Events\ShipmentStatusChanged;
use App\Modules\Shipping\Domain\Shipment;
use App\Modules\Shipping\Domain\ShipmentStatus;
use App\Modules\Shipping\Domain\ShipmentTrackingEvent;
use App\Modules\Shipping\Domain\ShipmentTransition;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class SyncShipmentTracking
{
    public function __construct(
        private readonly TrackingPort $trackingPort,
        private readonly OrderTransitions $orderTransitions,
    ) {}

    public function handle(Shipment $shipment): int
    {
        if ($shipment->awb === null || trim($shipment->awb) === '') {
            return 0;
        }

        // Panggilan provider tracking di luar DB transaction (AD-2 / ARC-P02).
        $events = $this->trackingPort->track($shipment->courier, $shipment->awb);

        if ($events === []) {
            return 0;
        }

        return DB::transaction(function () use ($shipment, $events): int {
            /** @var Shipment $locked */
            $locked = Shipment::query()->with('order')->lockForUpdate()->findOrFail($shipment->id);
            $recordedCount = 0;

            foreach ($events as $event) {
                $dedupHash = hash('sha256', sprintf(
                    '%d|%s|%s',
                    $locked->id,
                    $event->rawStatus,
                    $event->occurredAt->toIso8601String(),
                ));

                $record = ShipmentTrackingEvent::query()->firstOrCreate(
                    [
                        'shipment_id' => $locked->id,
                        'dedup_hash' => $dedupHash,
                    ],
                    [
                        'raw_status' => $event->rawStatus,
                        'mapped_status' => $event->mappedStatus,
                        'description' => $event->description,
                        'location' => $event->location,
                        'occurred_at' => $event->occurredAt,
                        'raw_payload' => $event->rawPayload,
                    ],
                );

                if ($record->wasRecentlyCreated) {
                    $recordedCount++;
                }

                if ($locked->status === $event->mappedStatus) {
                    continue;
                }

                if (! ShipmentTransition::canTransition($locked->status, $event->mappedStatus)) {
                    continue;
                }

                $fromStatus = $locked->status->value;
                $locked->transitionTo($event->mappedStatus);

                if ($event->mappedStatus === ShipmentStatus::Delivered) {
                    $locked->delivered_at = $event->occurredAt;
                } elseif ($event->mappedStatus === ShipmentStatus::Failed) {
                    $locked->failed_at = $event->occurredAt;
                    $locked->failure_reason = $event->description;
                }

                $locked->save();

                $this->syncOrderStatus($locked, $event->mappedStatus, $event->description);

                ShipmentStatusChanged::dispatch(
                    eventId: (string) Str::ulid(),
                    shipmentId: $locked->id,
                    orderId: $locked->order_id,
                    fromStatus: $fromStatus,
                    toStatus: $locked->status->value,
                    reason: $event->description,
                    occurredAt: CarbonImmutable::now(),
                );
            }

            return $recordedCount;
        });
    }

    private function syncOrderStatus(Shipment $shipment, ShipmentStatus $target, string $reason): void
    {
        $orderStatus = $shipment->order->status;

        if ($target === ShipmentStatus::Delivered && $orderStatus === OrderStatus::Shipped) {
            $this->orderTransitions->apply(
                orderId: $shipment->order_id,
                transition: OrderTransition::Deliver,
                actor: Actor::system(),
                reason: $reason,
            );
        } elseif ($target === ShipmentStatus::Failed && $orderStatus === OrderStatus::Shipped) {
            $this->orderTransitions->apply(
                orderId: $shipment->order_id,
                transition: OrderTransition::FailDelivery,
                actor: Actor::system(),
                reason: $reason,
            );
        }
    }
}

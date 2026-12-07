<?php

namespace App\Modules\Order\Listeners;

use App\Modules\Order\Contracts\OrderTransitions;
use App\Modules\Order\Domain\Actor;
use App\Modules\Order\Domain\Exceptions\InvalidOrderTransition;
use App\Modules\Order\Domain\OrderTransition;
use App\Modules\Shipping\Domain\Events\ShipmentStatusChanged;
use App\Modules\Shipping\Domain\ShipmentStatus;
use Illuminate\Contracts\Queue\ShouldQueue;

/** Apply tracking terminal states through Order's owning state machine (AD-12). */
final class UpdateOrderStatusOnShipmentStatusChanged implements ShouldQueue
{
    public function __construct(private readonly OrderTransitions $transitions) {}

    public function handle(ShipmentStatusChanged $event): void
    {
        $transition = match ($event->toStatus) {
            ShipmentStatus::Delivered->value => OrderTransition::Deliver,
            ShipmentStatus::Failed->value => OrderTransition::FailDelivery,
            default => null,
        };

        if ($transition === null) {
            return;
        }

        try {
            $this->transitions->apply(
                orderId: $event->orderId,
                transition: $transition,
                actor: Actor::system(),
                reason: $event->reason,
            );
        } catch (InvalidOrderTransition) {
            // Duplicate or stale shipment events do not reapply terminal transitions.
        }
    }
}

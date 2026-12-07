<?php

namespace App\Modules\Notification\Listeners;

use App\Modules\Notification\Infrastructure\OrderEmailNotifier;
use App\Modules\Shipping\Domain\Events\ShipmentStatusChanged;
use App\Modules\Shipping\Domain\ShipmentStatus;
use Illuminate\Contracts\Queue\ShouldQueue;

final class SendShipmentStatusNotification implements ShouldQueue
{
    public int $tries = 3;

    public int $timeout = OrderEmailNotifier::JOB_TIMEOUT_SECONDS;

    public int $backoff = OrderEmailNotifier::RETRY_BACKOFF_SECONDS;

    public function __construct(private readonly OrderEmailNotifier $notifier) {}

    public function handle(ShipmentStatusChanged $event): void
    {
        $status = ShipmentStatus::tryFrom($event->toStatus);

        $this->notifier->notify(
            eventId: $event->eventId,
            orderId: $event->orderId,
            template: 'shipment.status_changed',
            context: [
                'shipmentStatusLabel' => $status?->label() ?? $event->toStatus,
                'shipmentReason' => $event->reason,
            ],
        );
    }
}

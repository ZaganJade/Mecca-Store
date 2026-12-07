<?php

namespace App\Modules\Shipping\Actions;

use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Order\Domain\Actor;
use App\Modules\Order\Domain\Order;
use App\Modules\Shipping\Domain\Exceptions\FulfillmentNotAllowed;
use App\Modules\Shipping\Domain\Shipment;
use Illuminate\Support\Facades\DB;

final class UpdateManualAwb
{
    public function __construct(
        private readonly AuditLog $auditLog,
    ) {}

    public function handle(
        Order $order,
        string $awb,
        ?string $courier,
        ?string $service,
        Actor $actor,
        ?string $ipAddress = null,
    ): Shipment {
        $cleanAwb = strtoupper(trim($awb));

        return DB::transaction(function () use ($order, $cleanAwb, $courier, $service, $actor, $ipAddress): Shipment {
            /** @var Shipment|null $shipment */
            $shipment = Shipment::query()
                ->where('order_id', $order->id)
                ->lockForUpdate()
                ->first();

            if ($shipment === null) {
                throw FulfillmentNotAllowed::shipmentMissing($order->order_number);
            }

            $before = [
                'courier' => $shipment->courier,
                'service' => $shipment->service,
                'awb' => $shipment->awb,
            ];

            $shipment->awb = $cleanAwb;

            if ($courier !== null && trim($courier) !== '') {
                $shipment->courier = strtolower(trim($courier));
            }

            if ($service !== null && trim($service) !== '') {
                $shipment->service = strtoupper(trim($service));
            }

            $shipment->save();

            $this->auditLog->record(
                actorId: $actor->id,
                actorRole: $actor->type->value,
                action: 'shipping.awb_updated_manual',
                objectType: 'shipment',
                objectId: (string) $shipment->id,
                before: $before,
                after: [
                    'courier' => $shipment->courier,
                    'service' => $shipment->service,
                    'awb' => $shipment->awb,
                ],
                reason: 'Input nomor resi manual oleh admin.',
                ipAddress: $ipAddress,
                reference: $shipment->awb,
            );

            return $shipment;
        });
    }
}

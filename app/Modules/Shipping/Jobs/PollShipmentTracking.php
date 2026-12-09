<?php

namespace App\Modules\Shipping\Jobs;

use App\Modules\Administration\Contracts\JobFailureReference;
use App\Modules\Shipping\Actions\SyncShipmentTracking;
use App\Modules\Shipping\Domain\Shipment;
use App\Modules\Shipping\Domain\ShipmentStatus;
use App\Support\ProviderException;
use App\Support\Queue\BackgroundJob;
use Illuminate\Support\Facades\Log;

final class PollShipmentTracking extends BackgroundJob implements JobFailureReference
{
    public function __construct(
        public readonly ?int $shipmentId = null,
    ) {}

    public function failureReference(): ?array
    {
        return $this->shipmentId === null ? null : ['type' => 'shipment', 'id' => $this->shipmentId];
    }

    public function handle(SyncShipmentTracking $syncTracking): void
    {
        $query = Shipment::query()->whereNotNull('awb');

        if ($this->shipmentId !== null) {
            $query->whereKey($this->shipmentId);
        } else {
            $query->whereIn('status', [
                ShipmentStatus::PickedUp->value,
                ShipmentStatus::InTransit->value,
                ShipmentStatus::OutForDelivery->value,
            ]);
        }

        foreach ($query->cursor() as $shipment) {
            try {
                $syncTracking->handle($shipment);
            } catch (ProviderException $e) {
                // ARC-P04: kegagalan tracking tidak boleh merusak status transaksi.
                Log::warning('Polling tracking shipment gagal sementara.', [
                    'shipment_id' => $shipment->id,
                    'correlation_id' => $this->correlationId(),
                    'error_code' => $e->errorCode,
                    'retryable' => $e->retryable,
                ]);
                if ($e->retryable) {
                    throw $e;
                }
            }
        }
    }
}

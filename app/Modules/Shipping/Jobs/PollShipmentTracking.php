<?php

namespace App\Modules\Shipping\Jobs;

use App\Modules\Shipping\Actions\SyncShipmentTracking;
use App\Modules\Shipping\Domain\Shipment;
use App\Modules\Shipping\Domain\ShipmentStatus;
use App\Support\ProviderException;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

final class PollShipmentTracking implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 60;

    public function __construct(
        public readonly ?int $shipmentId = null,
    ) {}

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
                    'awb' => $shipment->awb,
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

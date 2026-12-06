<?php

namespace App\Modules\Shipping\Infrastructure;

use App\Modules\Shipping\Contracts\Data\CreateShipmentRequest;
use App\Modules\Shipping\Contracts\Data\ShipmentResult;
use App\Modules\Shipping\Contracts\Data\ShippingQuoteRequest;
use App\Modules\Shipping\Contracts\Data\ShippingRate;
use App\Modules\Shipping\Contracts\ShippingPort;
use App\Support\ProviderException;

final class MockShippingGateway implements ShippingPort
{
    /** @var array<string, ShipmentResult> */
    private array $shipmentsByIdempotencyKey = [];

    /**
     * @return list<ShippingRate>
     */
    public function quote(ShippingQuoteRequest $request): array
    {
        $kg = max(1, (int) ceil($request->weightGram / 1000));

        return [
            new ShippingRate(courier: 'jne', service: 'REG', cost: 18000 * $kg, etdDays: 3),
            new ShippingRate(courier: 'jne', service: 'YES', cost: 30000 * $kg, etdDays: 1),
            new ShippingRate(courier: 'jnt', service: 'EZ', cost: 17000 * $kg, etdDays: 3),
            new ShippingRate(courier: 'sicepat', service: 'REG', cost: 16000 * $kg, etdDays: 3),
        ];
    }

    public function createShipment(CreateShipmentRequest $request): ShipmentResult
    {
        if (isset($this->shipmentsByIdempotencyKey[$request->idempotencyKey])) {
            return $this->shipmentsByIdempotencyKey[$request->idempotencyKey];
        }

        if ($request->rate->courier === 'fail') {
            throw new ProviderException(
                message: 'Simulasi kegagalan pembuatan pengiriman pada mock shipping gateway.',
                errorCode: 'shipment_create_failed',
                retryable: true,
            );
        }

        $awb = 'MOCK-'.$request->orderNumber;
        $result = new ShipmentResult(
            awb: $awb,
            labelUrl: '/admin/shipping/labels/'.$awb,
        );

        $this->shipmentsByIdempotencyKey[$request->idempotencyKey] = $result;

        return $result;
    }

    public function reset(): void
    {
        $this->shipmentsByIdempotencyKey = [];
    }
}

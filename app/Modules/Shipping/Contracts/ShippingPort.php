<?php

namespace App\Modules\Shipping\Contracts;

interface ShippingPort
{
    /** @return list<ShippingRate> */
    public function quote(ShippingQuoteRequest $request): array;

    public function createShipment(ShipmentRequest $request): ShipmentResult;
}

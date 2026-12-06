<?php

namespace App\Modules\Shipping\Contracts;

use App\Modules\Shipping\Contracts\Data\CreateShipmentRequest;
use App\Modules\Shipping\Contracts\Data\ShipmentResult;
use App\Modules\Shipping\Contracts\Data\ShippingQuoteRequest;
use App\Modules\Shipping\Contracts\Data\ShippingRate;

interface ShippingPort
{
    /**
     * @return list<ShippingRate>
     */
    public function quote(ShippingQuoteRequest $request): array;

    public function createShipment(CreateShipmentRequest $request): ShipmentResult;
}

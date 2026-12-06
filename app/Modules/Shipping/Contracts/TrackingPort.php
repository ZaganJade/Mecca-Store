<?php

namespace App\Modules\Shipping\Contracts;

use App\Modules\Shipping\Contracts\Data\TrackingEvent;

interface TrackingPort
{
    /**
     * @return list<TrackingEvent>
     */
    public function track(string $courier, string $awb): array;
}

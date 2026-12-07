<?php

namespace App\Modules\Shipping\Contracts;


interface TrackingPort
{
    /**
     * @return list<TrackingEvent>
     */
    public function track(string $courier, string $awb): array;
}

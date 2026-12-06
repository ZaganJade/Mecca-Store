<?php

namespace App\Modules\Shipping\Domain;

use App\Modules\Shipping\Domain\Exceptions\InvalidShipmentTransition;

final class ShipmentTransition
{
    /**
     * @var array<string, list<string>>
     */
    private const MATRIX = [
        'label_created' => ['picked_up', 'failed'],
        'picked_up' => ['in_transit', 'out_for_delivery', 'delivered', 'failed'],
        'in_transit' => ['out_for_delivery', 'delivered', 'failed'],
        'out_for_delivery' => ['delivered', 'failed'],
        'failed' => ['picked_up', 'returning_to_sender'],
        'returning_to_sender' => ['returned_to_sender'],
        'delivered' => [],
        'returned_to_sender' => [],
    ];

    public static function canTransition(ShipmentStatus $from, ShipmentStatus $to): bool
    {
        return in_array($to->value, self::MATRIX[$from->value], true);
    }

    public static function assertAllowed(ShipmentStatus $from, ShipmentStatus $to): void
    {
        if (! self::canTransition($from, $to)) {
            throw InvalidShipmentTransition::fromTo($from, $to);
        }
    }
}

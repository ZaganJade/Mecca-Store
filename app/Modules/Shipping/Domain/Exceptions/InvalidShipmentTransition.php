<?php

namespace App\Modules\Shipping\Domain\Exceptions;

use App\Modules\Shipping\Domain\ShipmentStatus;
use DomainException;

final class InvalidShipmentTransition extends DomainException
{
    public static function fromTo(ShipmentStatus $from, ShipmentStatus $to): self
    {
        return new self(
            sprintf('Transisi status pengiriman dari [%s] ke [%s] tidak diizinkan.', $from->value, $to->value),
        );
    }
}

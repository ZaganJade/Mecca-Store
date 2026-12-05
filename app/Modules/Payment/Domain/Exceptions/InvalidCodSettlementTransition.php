<?php

namespace App\Modules\Payment\Domain\Exceptions;

use App\Modules\Payment\Domain\CodSettlementStatus;
use DomainException;

final class InvalidCodSettlementTransition extends DomainException
{
    public static function fromTo(CodSettlementStatus $from, CodSettlementStatus $to): self
    {
        return new self(
            sprintf('Transisi status COD settlement dari [%s] ke [%s] tidak diizinkan.', $from->value, $to->value),
        );
    }
}

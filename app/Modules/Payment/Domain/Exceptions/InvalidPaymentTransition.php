<?php

namespace App\Modules\Payment\Domain\Exceptions;

use App\Modules\Payment\Domain\PaymentStatus;
use DomainException;

final class InvalidPaymentTransition extends DomainException
{
    public function __construct(
        public readonly PaymentStatus $from,
        public readonly PaymentStatus $to,
        ?string $message = null,
    ) {
        parent::__construct(
            $message ?? sprintf('Transisi status payment dari [%s] ke [%s] tidak diizinkan.', $from->value, $to->value)
        );
    }
}

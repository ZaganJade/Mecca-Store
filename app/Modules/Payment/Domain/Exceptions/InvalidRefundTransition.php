<?php

namespace App\Modules\Payment\Domain\Exceptions;

use App\Modules\Payment\Domain\RefundStatus;
use DomainException;

final class InvalidRefundTransition extends DomainException
{
    public function __construct(
        public readonly RefundStatus $from,
        public readonly RefundStatus $to,
    ) {
        parent::__construct(
            "Transisi status refund dari [{$from->value}] ke [{$to->value}] tidak diizinkan."
        );
    }
}

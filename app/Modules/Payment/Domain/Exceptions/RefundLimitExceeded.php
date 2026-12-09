<?php

namespace App\Modules\Payment\Domain\Exceptions;

use DomainException;

final class RefundLimitExceeded extends DomainException
{
    public function __construct(
        public readonly int $paymentId,
        public readonly int $requestedAmount,
        public readonly int $remainingEligibleAmount,
        ?string $message = null,
    ) {
        parent::__construct(
            $message ?? "Nominal refund (Rp {$requestedAmount}) melebihi sisa nominal eligible terbayar (Rp {$remainingEligibleAmount})."
        );
    }
}

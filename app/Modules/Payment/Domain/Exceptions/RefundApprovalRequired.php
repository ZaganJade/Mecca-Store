<?php

namespace App\Modules\Payment\Domain\Exceptions;

use DomainException;

final class RefundApprovalRequired extends DomainException
{
    public function __construct(
        public readonly int $amount,
        public readonly int $threshold,
    ) {
        parent::__construct(
            "Refund sebesar Rp {$amount} melebihi batas approval (Rp {$threshold}) dan memerlukan persetujuan Owner."
        );
    }
}

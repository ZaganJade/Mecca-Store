<?php

namespace App\Modules\Payment\Contracts;

use App\Modules\Payment\Contracts\Data\RefundSummary;
use App\Modules\Payment\Contracts\Data\RequestRefundCommand;

interface Refunds
{
    public function request(RequestRefundCommand $command): RefundSummary;
}

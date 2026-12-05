<?php

namespace App\Modules\Payment\Domain;

enum CodSettlementStatus: string
{
    case AwaitingCollection = 'awaiting_collection';
    case Collected = 'collected';
    case Settled = 'settled';
    case Discrepancy = 'discrepancy';
    case Failed = 'failed';
}

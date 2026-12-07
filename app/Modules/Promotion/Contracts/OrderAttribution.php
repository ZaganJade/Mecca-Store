<?php

namespace App\Modules\Promotion\Contracts;

use App\Modules\Promotion\Domain\CampaignAttribution;

interface OrderAttribution
{
    public function current(): CampaignAttribution;

    /** @param list<string> $voucherCodes */
    public function record(int $orderId, CampaignAttribution $snapshot, array $voucherCodes = []): void;
}

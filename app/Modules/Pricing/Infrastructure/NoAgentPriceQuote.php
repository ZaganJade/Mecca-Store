<?php

namespace App\Modules\Pricing\Infrastructure;

use App\Models\User;
use App\Modules\Pricing\Contracts\AgentPriceQuote;

final class NoAgentPriceQuote implements AgentPriceQuote
{
    public function forViewer(array $skuIds, ?User $viewer): array
    {
        return array_fill_keys($skuIds, null);
    }
}

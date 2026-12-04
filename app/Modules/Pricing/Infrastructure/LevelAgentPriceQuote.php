<?php

namespace App\Modules\Pricing\Infrastructure;

use App\Models\User;
use App\Modules\Catalog\Contracts\CatalogRetailPrices;
use App\Modules\Customer\Contracts\AgentDirectory;
use App\Modules\Pricing\Contracts\AgentPriceQuote;

/**
 * Default price list agen per level dari fixture PRD §12A: retail dikurangi diskon
 * level (bps), dibulatkan half-up sekali (AD-10). Override per SKU dan floor margin
 * agen menyusul di price list Story 10.3.
 */
final class LevelAgentPriceQuote implements AgentPriceQuote
{
    public function __construct(
        private readonly AgentDirectory $agents,
        private readonly CatalogRetailPrices $catalog,
    ) {}

    public function forViewer(array $skuIds, ?User $viewer): array
    {
        $quotes = array_fill_keys($skuIds, null);
        $agent = $this->agents->activeAgent($viewer?->id);

        if ($agent === null) {
            return $quotes;
        }

        foreach ($this->catalog->forSkus($skuIds) as $skuId => $retail) {
            $quotes[$skuId] = $retail - intdiv($retail * $agent->discountBps + 5_000, 10_000);
        }

        return $quotes;
    }
}

<?php

namespace App\Modules\Pricing\Infrastructure;

use App\Models\User;
use App\Modules\Catalog\Contracts\CatalogRetailPrices;
use App\Modules\Customer\Contracts\AgentDirectory;
use App\Modules\Pricing\Contracts\AgentPriceQuote;

/**
 * Implementasi resmi Story 10.3 untuk `AgentPriceQuote` (FR-029, FR-033, BRULE-11):
 *
 * - Hanya mengembalikan harga agen untuk agen berstatus `active`; tamu, pelanggan biasa,
 *   dan agen non-aktif selalu menerima `null`.
 * - Prioritas: override eksplisit di `sku_price_lists` untuk `(sku, level)` yang sudah efektif;
 *   bila belum ada override, memakai harga retail efektif dikurangi diskon level (bps) half-up.
 */
final class PriceListAgentPriceQuote implements AgentPriceQuote
{
    public function __construct(
        private readonly AgentDirectory $agents,
        private readonly CatalogRetailPrices $catalog,
        private readonly PriceListResolver $priceLists,
    ) {}

    public function forViewer(array $skuIds, ?User $viewer): array
    {
        $quotes = array_fill_keys($skuIds, null);
        $agent = $this->agents->activeAgent($viewer?->id);

        if ($agent === null || $skuIds === []) {
            return $quotes;
        }

        $now = now();
        $catalogRetail = $this->catalog->forSkus($skuIds);
        $retailOverrides = $this->priceLists->effectiveRetailAt($skuIds, $now);
        $agentOverrides = $this->priceLists->effectiveAgentAt($skuIds, $agent->level, $now);

        foreach ($skuIds as $skuId) {
            if (isset($agentOverrides[$skuId])) {
                $quotes[$skuId] = $agentOverrides[$skuId]->price;

                continue;
            }

            $effectiveRetail = isset($retailOverrides[$skuId])
                ? $retailOverrides[$skuId]->price
                : ($catalogRetail[$skuId] ?? null);

            if ($effectiveRetail === null) {
                continue;
            }

            $quotes[$skuId] = $effectiveRetail - intdiv($effectiveRetail * $agent->discountBps + 5_000, 10_000);
        }

        return $quotes;
    }
}

<?php

namespace App\Modules\Pricing\Infrastructure;

use App\Modules\Pricing\Domain\PriceChannel;
use App\Modules\Pricing\Domain\SkuPriceList;
use DateTimeInterface;

/**
 * Mengambil entri price list yang efektif pada waktu tertentu per SKU dan kanal.
 */
final class PriceListResolver
{
    /**
     * @param  list<int>  $skuIds
     * @return array<int, SkuPriceList> sku_id => entri retail efektif
     */
    public function effectiveRetailAt(array $skuIds, DateTimeInterface $at): array
    {
        if ($skuIds === []) {
            return [];
        }

        $rows = SkuPriceList::query()
            ->whereIn('product_variant_id', $skuIds)
            ->where('channel', PriceChannel::Retail->value)
            ->whereNull('agent_level_code')
            ->where('effective_from', '<=', $at)
            ->orderBy('effective_from')
            ->orderBy('id')
            ->get();

        $resolved = [];
        foreach ($rows as $row) {
            $resolved[$row->product_variant_id] = $row;
        }

        return $resolved;
    }

    /**
     * @param  list<int>  $skuIds
     * @return array<int, SkuPriceList> sku_id => entri override agen efektif untuk level tertentu
     */
    public function effectiveAgentAt(array $skuIds, string $agentLevelCode, DateTimeInterface $at): array
    {
        if ($skuIds === []) {
            return [];
        }

        $rows = SkuPriceList::query()
            ->whereIn('product_variant_id', $skuIds)
            ->where('channel', PriceChannel::Agent->value)
            ->where('agent_level_code', $agentLevelCode)
            ->where('effective_from', '<=', $at)
            ->orderBy('effective_from')
            ->orderBy('id')
            ->get();

        $resolved = [];
        foreach ($rows as $row) {
            $resolved[$row->product_variant_id] = $row;
        }

        return $resolved;
    }
}

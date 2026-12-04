<?php

namespace App\Modules\Pricing\Infrastructure;

use App\Modules\Pricing\Contracts\HppLookup;
use App\Modules\Pricing\Domain\HppVersion;
use DateTimeInterface;

final class HppVersionLookup implements HppLookup
{
    public function effectiveAt(array $skuIds, DateTimeInterface $at): array
    {
        $result = array_fill_keys($skuIds, ['hpp' => null, 'is_complete' => false, 'hpp_version_id' => null]);

        $versions = HppVersion::query()
            ->whereIn('product_variant_id', $skuIds)
            ->where('effective_from', '<=', $at)
            ->orderBy('effective_from')
            ->orderBy('version_no')
            ->get();

        foreach ($versions as $version) {
            $result[$version->product_variant_id] = [
                'hpp' => $version->total,
                'is_complete' => $version->is_complete,
                'hpp_version_id' => $version->id,
            ];
        }

        return $result;
    }
}

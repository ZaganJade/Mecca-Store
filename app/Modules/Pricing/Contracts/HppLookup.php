<?php

namespace App\Modules\Pricing\Contracts;

use DateTimeInterface;

/**
 * HPP yang berlaku per SKU pada waktu tertentu (BRULE-14). Dipakai saat order dibuat
 * untuk snapshot HPP dan oleh profit snapshot (Story 10.4).
 */
interface HppLookup
{
    /**
     * @param  list<int>  $skuIds
     * @return array<int, array{hpp: int|null, is_complete: bool, hpp_version_id: int|null}>
     *                                                                                       SKU tanpa versi efektif: hpp null dan is_complete false (BRULE-16)
     */
    public function effectiveAt(array $skuIds, DateTimeInterface $at): array;
}

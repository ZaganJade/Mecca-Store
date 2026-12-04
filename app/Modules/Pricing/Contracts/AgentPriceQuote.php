<?php

namespace App\Modules\Pricing\Contracts;

use App\Models\User;

/**
 * Harga agen per SKU untuk penampil tertentu (FR-029, FR-033).
 *
 * Hanya mengembalikan harga bila penampil adalah agen berstatus active; selain itu null,
 * sehingga pengunjung dan pelanggan biasa tidak pernah menerima harga agen (FSD 2.4).
 * Implementasi default AD-14 selalu null sampai price list agen (Story 10.3) dan
 * status agen (Story 11.2/11.3) tersedia.
 */
interface AgentPriceQuote
{
    /**
     * @param  list<int>  $skuIds
     * @return array<int, int|null> sku_id => harga agen rupiah atau null
     */
    public function forViewer(array $skuIds, ?User $viewer): array;
}

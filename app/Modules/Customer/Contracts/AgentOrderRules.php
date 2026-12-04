<?php

namespace App\Modules\Customer\Contracts;

use App\Modules\Customer\Domain\AgentOrderCheck;

/**
 * Rule agen yang dipanggil checkout saat validasi ulang (Story 5.4, AC-5.9).
 *
 * - Hanya berlaku untuk agen active dengan aturan efektif (BRULE-11).
 * - Minimum order dihitung dari total qty per order (fixture PRD §12A, BRULE-12).
 * - Voucher retail tidak berlaku pada order dengan harga agen.
 * Harga agen per baris diambil checkout dari Pricing `AgentPriceQuote`.
 */
interface AgentOrderRules
{
    /**
     * @param  list<array{sku_id: int, quantity: int}>  $lines
     */
    public function check(?int $userId, array $lines): AgentOrderCheck;
}

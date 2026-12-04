<?php

namespace App\Modules\Checkout\Contracts;

use App\Modules\Checkout\Domain\CodEligibility;

/**
 * Evaluasi aturan COD (FR-013). Semua nilai kebijakan dibaca dari Settings,
 * bukan literal (AD-13, PRD §12A).
 */
interface CodEligibilityCheck
{
    /**
     * @param  array{area_code: string, total: int, product_ids: array<int, int>, customer_id: int|null}  $context
     */
    public function evaluate(array $context): CodEligibility;
}

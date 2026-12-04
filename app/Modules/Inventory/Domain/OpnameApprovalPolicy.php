<?php

namespace App\Modules\Inventory\Domain;

use App\Modules\Administration\Contracts\Settings;

/**
 * Ambang variance yang butuh persetujuan owner (BRULE-23, PRD 12A).
 * Nilai dibaca dari Settings, tidak pernah literal di kode.
 */
final class OpnameApprovalPolicy
{
    public function __construct(private readonly Settings $settings) {}

    /**
     * Variance perlu approval bila melewati salah satu ambang: kuantitas per SKU
     * atau nilai rupiah total per opname.
     *
     * @param  iterable<StockOpnameLine>  $lines
     */
    public function requiresApproval(iterable $lines): bool
    {
        $maxQty = (int) $this->settings->get('inventory.variance_approval_qty', 0);
        $maxValue = (int) $this->settings->get('inventory.variance_approval_value', 0);

        foreach ($lines as $line) {
            if ($maxQty > 0 && abs((int) $line->variance) > $maxQty) {
                return true;
            }
        }

        $totalValue = 0;

        foreach ($lines as $line) {
            $totalValue += abs((int) $line->variance_value);
        }

        return $maxValue > 0 && $totalValue > $maxValue;
    }
}

<?php

namespace App\Modules\Checkout\Infrastructure;

use App\Modules\Administration\Contracts\Settings;
use App\Modules\Catalog\Contracts\CodProducts;
use App\Modules\Checkout\Contracts\CodEligibilityCheck;
use App\Modules\Checkout\Domain\CodEligibility;
use App\Modules\Checkout\Domain\CodRejectionReason;
use App\Modules\Order\Contracts\CodDeliveryHistory;

final class SettingsCodEligibility implements CodEligibilityCheck
{
    public function __construct(
        private readonly Settings $settings,
        private readonly CodProducts $products,
        private readonly CodDeliveryHistory $history,
    ) {}

    public function evaluate(array $context): CodEligibility
    {
        $maxOrderValue = (int) $this->settings->get('cod.max_order_value', 0);
        $areas = (array) $this->settings->get('cod.areas', []);
        $reasons = [];

        if (! in_array($context['area_code'], $areas, true)) {
            $reasons[] = CodRejectionReason::AreaNotCovered;
        }

        if ($maxOrderValue > 0 && $context['total'] > $maxOrderValue) {
            $reasons[] = CodRejectionReason::AboveMaxValue;
        }

        if (! $this->productsEligible($context['product_ids'])) {
            $reasons[] = CodRejectionReason::ProductNotEligible;
        }

        if ($this->exceedsFailedDeliveries($context['customer_id'])) {
            $reasons[] = CodRejectionReason::TooManyFailedDeliveries;
        }

        return $reasons === []
            ? CodEligibility::allowed($maxOrderValue)
            : CodEligibility::rejected($reasons, $maxOrderValue);
    }

    /**
     * @param  array<int, int>  $productIds
     */
    private function productsEligible(array $productIds): bool
    {
        if ($productIds === []) {
            return true;
        }

        return $this->products->allEligible($productIds);
    }

    private function exceedsFailedDeliveries(?int $customerId): bool
    {
        if ($customerId === null) {
            return false;
        }

        $maxFailed = (int) $this->settings->get('cod.max_failed_history', 0);
        $windowDays = (int) $this->settings->get('cod.failed_window_days', 0);

        if ($maxFailed <= 0 || $windowDays <= 0) {
            return false;
        }

        $failed = $this->history->failedCount($customerId, now()->subDays($windowDays));

        return $failed >= $maxFailed;
    }
}

<?php

namespace App\Modules\Promotion\Contracts;

final readonly class PromotionResult
{
    /**
     * @param  array<int, int>  $lineDiscounts
     * @param  list<string>  $voucherCodes
     * @param  array<string, string|null>  $attribution
     */
    public function __construct(
        public array $lineDiscounts,
        public int $discountTotal,
        public int $shippingDiscount,
        public array $voucherCodes,
        public array $attribution,
    ) {}
}

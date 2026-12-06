<?php

namespace App\Modules\Promotion\Contracts;

interface PromotionEvaluator
{
    /** @param array<string, mixed> $cart */
    public function apply(array $cart, ?string $code): PromotionResult;
}

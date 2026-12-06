<?php

namespace App\Modules\Promotion\Infrastructure;

use App\Modules\Promotion\Contracts\OrderAttribution;
use App\Modules\Promotion\Contracts\PromotionEvaluator;
use App\Modules\Promotion\Contracts\PromotionResult;
use Illuminate\Validation\ValidationException;

/** Default progresif AD-14; diganti story voucher 13.1/13.2, bukan promo rekaan. */
final class DefaultPromotionEvaluator implements PromotionEvaluator
{
    public function __construct(private readonly OrderAttribution $attribution) {}

    public function apply(array $cart, ?string $code): PromotionResult
    {
        if ($code !== null && trim($code) !== '') {
            throw ValidationException::withMessages(['voucher_code' => 'Voucher belum tersedia. Hapus kode untuk melanjutkan tanpa diskon.']);
        }

        return new PromotionResult([], 0, 0, [], $this->attribution->current()->toArray());
    }
}

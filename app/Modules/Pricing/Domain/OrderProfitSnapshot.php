<?php

namespace App\Modules\Pricing\Domain;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $order_id
 * @property int $item_revenue
 * @property int $promo_discount
 * @property int $hpp_total
 * @property bool $hpp_complete
 * @property int|null $payment_fee
 * @property int $shipping_charged
 * @property int|null $shipping_actual
 * @property int $shipping_subsidy
 * @property int $other_costs
 * @property int $refunded_item_amount
 * @property int $reversed_hpp
 * @property int $contribution_profit
 * @property bool $is_complete
 */
#[Fillable([
    'order_id', 'item_revenue', 'promo_discount', 'hpp_total', 'hpp_complete', 'payment_fee',
    'shipping_charged', 'shipping_actual', 'shipping_subsidy', 'other_costs', 'refunded_item_amount',
    'reversed_hpp', 'contribution_profit', 'is_complete',
])]
class OrderProfitSnapshot extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'item_revenue' => 'integer',
            'promo_discount' => 'integer',
            'hpp_total' => 'integer',
            'hpp_complete' => 'boolean',
            'payment_fee' => 'integer',
            'shipping_charged' => 'integer',
            'shipping_actual' => 'integer',
            'shipping_subsidy' => 'integer',
            'other_costs' => 'integer',
            'refunded_item_amount' => 'integer',
            'reversed_hpp' => 'integer',
            'contribution_profit' => 'integer',
            'is_complete' => 'boolean',
        ];
    }

    /**
     * Hitung ulang profit dan label kelengkapan dari kolom yang tersimpan.
     */
    public function recalculate(): void
    {
        $this->contribution_profit = ContributionProfit::calculate($this);
        $this->is_complete = ContributionProfit::isComplete($this);
    }
}

<?php

namespace App\Modules\Customer\Domain;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $code
 * @property string $label
 * @property int $discount_bps
 * @property int $min_order_qty
 * @property string $stock_visibility quantity|status
 */
#[Fillable(['code', 'label', 'discount_bps', 'min_order_qty', 'stock_visibility'])]
class AgentLevel extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'discount_bps' => 'integer',
            'min_order_qty' => 'integer',
        ];
    }

    /**
     * @return array{code: string, label: string, discount_bps: int, min_order_qty: int, stock_visibility: string}
     */
    public function toRule(): array
    {
        return [
            'code' => $this->code,
            'label' => $this->label,
            'discount_bps' => $this->discount_bps,
            'min_order_qty' => $this->min_order_qty,
            'stock_visibility' => $this->stock_visibility,
        ];
    }
}

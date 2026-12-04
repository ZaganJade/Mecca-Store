<?php

namespace App\Modules\Inventory\Domain;

use App\Modules\Catalog\Domain\ProductVariant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Baris hitung fisik stock opname. `variance` = counted - system; nilai variance
 * memakai HPP saat baris dihitung (BRULE-23).
 *
 * @property int $id
 * @property int $stock_opname_id
 * @property int $product_variant_id
 * @property int $system_on_hand
 * @property int $counted_on_hand
 * @property int $variance
 * @property int $variance_value
 */
#[Fillable([
    'stock_opname_id',
    'product_variant_id',
    'system_on_hand',
    'counted_on_hand',
    'variance',
    'variance_value',
])]
class StockOpnameLine extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'system_on_hand' => 'integer',
            'counted_on_hand' => 'integer',
            'variance' => 'integer',
            'variance_value' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<StockOpname, $this>
     */
    public function opname(): BelongsTo
    {
        return $this->belongsTo(StockOpname::class, 'stock_opname_id');
    }

    /**
     * @return BelongsTo<ProductVariant, $this>
     */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }
}

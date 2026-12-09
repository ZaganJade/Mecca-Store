<?php

namespace App\Modules\Inventory\Domain;

use App\Modules\Catalog\Domain\ProductVariant;
use Database\Factories\StockBalanceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $product_variant_id
 * @property int $on_hand
 * @property int $reserved
 * @property int|null $low_stock_threshold null = default Settings `inventory.low_stock_threshold`
 */
#[Fillable(['product_variant_id', 'on_hand', 'reserved'])]
class StockBalance extends Model
{
    /** @use HasFactory<StockBalanceFactory> */
    use HasFactory;

    protected static function newFactory(): StockBalanceFactory
    {
        return StockBalanceFactory::new();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'on_hand' => 'integer',
            'reserved' => 'integer',
            'low_stock_threshold' => 'integer',
        ];
    }

    public function available(): int
    {
        return max(0, $this->on_hand - $this->reserved);
    }

    public function lowStockThreshold(int $default): int
    {
        return $this->low_stock_threshold ?? $default;
    }

    /**
     * SKU dengan stok tersedia <= ambang per SKU atau default (FR-025).
     *
     * @param  Builder<self>  $query
     */
    public function scopeLowStock(Builder $query, int $defaultThreshold): void
    {
        // Tanpa pengurangan: kolom unsigned di MySQL menolak hasil negatif.
        $query->whereRaw('on_hand <= reserved + COALESCE(low_stock_threshold, ?)', [$defaultThreshold]);
    }

    /**
     * @return BelongsTo<ProductVariant, $this>
     */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }
}

<?php

namespace App\Modules\Inventory\Domain;

use App\Models\User;
use App\Modules\Catalog\Domain\ProductVariant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Ledger movement stok append-only (DAT-13). Tidak ada update/delete.
 *
 * @property int $id
 * @property int $product_variant_id
 * @property StockMovementType $type
 * @property int $quantity
 * @property int $balance_after
 * @property string|null $reason
 */
#[Fillable([
    'product_variant_id',
    'type',
    'quantity',
    'balance_after',
    'reference_type',
    'reference_id',
    'actor_id',
    'reason',
])]
class StockMovement extends Model
{
    public const UPDATED_AT = null;

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Movement stok bersifat append-only.'));
        static::deleting(fn () => throw new LogicException('Movement stok bersifat append-only.'));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => StockMovementType::class,
            'quantity' => 'integer',
            'balance_after' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<ProductVariant, $this>
     */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}

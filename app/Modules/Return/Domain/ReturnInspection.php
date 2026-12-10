<?php

namespace App\Modules\Return\Domain;

use App\Models\User;
use App\Modules\Catalog\Domain\ProductVariant;
use Carbon\CarbonInterface;
use Database\Factories\ReturnInspectionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Hasil inspeksi barang retur (FR-036). Satu baris per SKU yang diperiksa.
 * Menjadi kunci idempotensi restock: listener Inventory memakai `id` baris ini.
 *
 * @property int $id
 * @property int $return_id
 * @property int|null $return_item_id
 * @property string|null $event_id
 * @property string $return_number
 * @property int $product_variant_id
 * @property int $quantity
 * @property InspectionResult $result
 * @property string|null $notes
 * @property int|null $inspector_id
 * @property CarbonInterface $created_at
 */
#[Fillable([
    'return_id',
    'return_item_id',
    'event_id',
    'return_number',
    'product_variant_id',
    'quantity',
    'result',
    'notes',
    'inspector_id',
])]
class ReturnInspection extends Model
{
    /** @use HasFactory<ReturnInspectionFactory> */
    use HasFactory;

    protected static function newFactory(): ReturnInspectionFactory
    {
        return ReturnInspectionFactory::new();
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Hasil inspeksi bersifat append-only.'));
        static::deleting(fn () => throw new LogicException('Hasil inspeksi bersifat append-only.'));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'result' => InspectionResult::class,
            'quantity' => 'integer',
            'created_at' => 'immutable_datetime',
        ];
    }

    public function allowsRestock(): bool
    {
        return $this->result->allowsRestock() && $this->quantity > 0;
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
    public function inspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspector_id');
    }
}

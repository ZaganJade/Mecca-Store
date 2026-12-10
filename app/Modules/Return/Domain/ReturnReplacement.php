<?php

namespace App\Modules\Return\Domain;

use App\Models\User;
use App\Modules\Catalog\Domain\ProductVariant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Replacement barang retur (FR-037, BRULE-22).
 *
 * Setiap replacement membawa referensi **sendiri** yang tidak boleh bertabrakan
 * dengan dokumen asal:
 * - `replacement_order_number` — order pengganti (bukan order asal),
 * - `replacement_shipment_number` — shipment pengganti (bukan shipment asal),
 * - `movement_reference` — movement penambah stok pengganti.
 *
 * @property int $id
 * @property string $replacement_number
 * @property int $return_id
 * @property string $return_number
 * @property string $origin_order_number
 * @property int|null $replacement_order_id
 * @property string|null $replacement_order_number
 * @property string|null $replacement_shipment_number
 * @property string|null $movement_reference
 * @property int $product_variant_id
 * @property int $quantity
 * @property ReplacementStatus $status
 * @property string|null $notes
 * @property int|null $created_by
 */
#[Fillable([
    'replacement_number',
    'return_id',
    'return_number',
    'origin_order_number',
    'replacement_order_id',
    'replacement_order_number',
    'replacement_shipment_number',
    'movement_reference',
    'product_variant_id',
    'quantity',
    'status',
    'notes',
    'created_by',
])]
class ReturnReplacement extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ReplacementStatus::class,
            'quantity' => 'integer',
            'created_at' => 'immutable_datetime',
        ];
    }

    /**
     * Semua referensi mandiri sudah terisi (BRULE-22).
     */
    public function hasCompleteReferences(): bool
    {
        return filled($this->replacement_order_number)
            && filled($this->replacement_shipment_number)
            && filled($this->movement_reference);
    }

    /**
     * Referensi replacement tidak boleh sama dengan dokumen asal.
     */
    public function referencesAreDistinct(): bool
    {
        return $this->replacement_order_number !== $this->origin_order_number
            && $this->replacement_shipment_number !== $this->origin_order_number;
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
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

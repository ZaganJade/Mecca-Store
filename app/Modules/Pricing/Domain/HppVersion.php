<?php

namespace App\Modules\Pricing\Domain;

use App\Modules\Catalog\Domain\ProductVariant;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

/**
 * @property int $id
 * @property int $product_variant_id
 * @property int $version_no
 * @property CarbonImmutable $effective_from
 * @property int $total
 * @property bool $is_complete
 * @property string|null $notes
 * @property int|null $created_by
 * @property CarbonImmutable $created_at
 */
#[Fillable(['product_variant_id', 'version_no', 'effective_from', 'total', 'is_complete', 'notes', 'created_by', 'created_at'])]
class HppVersion extends Model
{
    public const UPDATED_AT = null;

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Versi HPP tidak boleh diubah; buat versi baru.'));
        static::deleting(fn () => throw new LogicException('Versi HPP tidak boleh dihapus.'));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'effective_from' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'total' => 'integer',
            'is_complete' => 'boolean',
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
     * @return HasMany<HppComponent, $this>
     */
    public function components(): HasMany
    {
        return $this->hasMany(HppComponent::class)->orderBy('id');
    }
}

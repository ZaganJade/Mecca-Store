<?php

namespace App\Modules\Pricing\Domain;

use App\Models\User;
use App\Modules\Catalog\Domain\ProductVariant;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Entri price list retail atau agen per SKU dengan referensi versi HPP dan
 * tanggal efektif (FR-029, AC-10.4, BRULE-14). Append-only seperti `HppVersion`.
 *
 * @property int $id
 * @property int $product_variant_id
 * @property PriceChannel $channel
 * @property string|null $agent_level_code
 * @property int|null $hpp_version_id
 * @property int $price
 * @property int|null $margin_bps
 * @property CarbonImmutable $effective_from
 * @property int|null $price_approval_id
 * @property string|null $notes
 * @property int|null $created_by
 * @property CarbonImmutable $created_at
 */
#[Fillable([
    'product_variant_id',
    'channel',
    'agent_level_code',
    'hpp_version_id',
    'price',
    'margin_bps',
    'effective_from',
    'price_approval_id',
    'notes',
    'created_by',
    'created_at',
])]
class SkuPriceList extends Model
{
    public const UPDATED_AT = null;

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Riwayat price list tidak boleh diubah; terbitkan entri baru dengan tanggal efektif.'));
        static::deleting(fn () => throw new LogicException('Riwayat price list tidak boleh dihapus.'));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'channel' => PriceChannel::class,
            'price' => 'integer',
            'margin_bps' => 'integer',
            'effective_from' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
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
     * @return BelongsTo<HppVersion, $this>
     */
    public function hppVersion(): BelongsTo
    {
        return $this->belongsTo(HppVersion::class, 'hpp_version_id');
    }

    /**
     * @return BelongsTo<PriceApproval, $this>
     */
    public function approval(): BelongsTo
    {
        return $this->belongsTo(PriceApproval::class, 'price_approval_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

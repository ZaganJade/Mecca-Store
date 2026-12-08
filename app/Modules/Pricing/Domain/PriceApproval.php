<?php

namespace App\Modules\Pricing\Domain;

use App\Models\User;
use App\Modules\Catalog\Domain\ProductVariant;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Permintaan dan keputusan approval owner untuk harga di bawah floor margin
 * (`price_below_floor`, BRULE-13, FR-030, PRD §12A).
 *
 * @property int $id
 * @property string $approval_type
 * @property int $product_variant_id
 * @property PriceChannel $channel
 * @property string|null $agent_level_code
 * @property int|null $hpp_version_id
 * @property int|null $hpp_snapshot
 * @property int|null $current_price
 * @property int $proposed_price
 * @property int $margin_bps
 * @property int $floor_margin_bps
 * @property CarbonImmutable|null $effective_from
 * @property PriceApprovalStatus $status
 * @property string $reason
 * @property string|null $decision_reason
 * @property int $requested_by
 * @property int|null $decided_by
 * @property CarbonImmutable|null $decided_at
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 */
#[Fillable([
    'approval_type',
    'product_variant_id',
    'channel',
    'agent_level_code',
    'hpp_version_id',
    'hpp_snapshot',
    'current_price',
    'proposed_price',
    'margin_bps',
    'floor_margin_bps',
    'effective_from',
    'status',
    'reason',
    'decision_reason',
    'requested_by',
    'decided_by',
    'decided_at',
])]
class PriceApproval extends Model
{
    public const TYPE_BELOW_FLOOR = 'price_below_floor';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'channel' => PriceChannel::class,
            'status' => PriceApprovalStatus::class,
            'hpp_snapshot' => 'integer',
            'current_price' => 'integer',
            'proposed_price' => 'integer',
            'margin_bps' => 'integer',
            'floor_margin_bps' => 'integer',
            'effective_from' => 'immutable_datetime',
            'decided_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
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
     * @return BelongsTo<User, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}

<?php

namespace App\Modules\Order\Domain;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Riwayat status order, append-only (DAT-21).
 *
 * @property int $id
 * @property int $order_id
 * @property OrderTransition $transition
 * @property OrderStatus|null $from_status
 * @property OrderStatus $to_status
 * @property ActorType $actor_type
 * @property int|null $actor_id
 * @property string|null $reason
 * @property bool $is_exception
 * @property CarbonImmutable $created_at
 */
#[Fillable(['order_id', 'transition', 'from_status', 'to_status', 'actor_type', 'actor_id', 'reason', 'is_exception', 'created_at'])]
class OrderStatusHistory extends Model
{
    public const UPDATED_AT = null;

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Riwayat status order tidak boleh diubah.'));
        static::deleting(fn () => throw new LogicException('Riwayat status order tidak boleh dihapus.'));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'transition' => OrderTransition::class,
            'from_status' => OrderStatus::class,
            'to_status' => OrderStatus::class,
            'actor_type' => ActorType::class,
            'is_exception' => 'boolean',
            'created_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}

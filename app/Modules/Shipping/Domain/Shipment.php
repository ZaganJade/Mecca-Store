<?php

namespace App\Modules\Shipping\Domain;

use App\Modules\Order\Domain\Order;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $order_id
 * @property string $courier
 * @property string $service
 * @property string|null $awb
 * @property string|null $label_url
 * @property ShipmentStatus $status
 * @property string $idempotency_key
 * @property string|null $packing_notes
 * @property string|null $handover_notes
 * @property string|null $failure_reason
 * @property CarbonImmutable|null $packed_at
 * @property CarbonImmutable|null $label_created_at
 * @property CarbonImmutable|null $handed_over_at
 * @property CarbonImmutable|null $delivered_at
 * @property CarbonImmutable|null $failed_at
 * @property int|null $packed_by
 * @property int|null $handed_over_by
 * @property-read Order $order
 */
class Shipment extends Model
{
    protected $table = 'shipments';

    protected $fillable = [
        'order_id',
        'courier',
        'service',
        'awb',
        'label_url',
        'status',
        'idempotency_key',
        'packing_notes',
        'handover_notes',
        'failure_reason',
        'packed_at',
        'label_created_at',
        'handed_over_at',
        'delivered_at',
        'failed_at',
        'packed_by',
        'handed_over_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ShipmentStatus::class,
            'packed_at' => 'immutable_datetime',
            'label_created_at' => 'immutable_datetime',
            'handed_over_at' => 'immutable_datetime',
            'delivered_at' => 'immutable_datetime',
            'failed_at' => 'immutable_datetime',
        ];
    }

    public function transitionTo(ShipmentStatus $target): void
    {
        ShipmentTransition::assertAllowed($this->status, $target);
        $this->status = $target;
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return HasMany<ShipmentTrackingEvent, $this>
     */
    public function trackingEvents(): HasMany
    {
        return $this->hasMany(ShipmentTrackingEvent::class)->orderBy('occurred_at')->orderBy('id');
    }
}

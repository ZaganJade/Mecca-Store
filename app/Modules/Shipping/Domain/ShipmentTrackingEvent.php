<?php

namespace App\Modules\Shipping\Domain;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $shipment_id
 * @property string $raw_status
 * @property ShipmentStatus $mapped_status
 * @property string $description
 * @property string|null $location
 * @property CarbonImmutable $occurred_at
 * @property array<string, mixed> $raw_payload
 * @property string $dedup_hash
 * @property-read Shipment $shipment
 */
class ShipmentTrackingEvent extends Model
{
    protected $table = 'shipment_tracking_events';

    protected $fillable = [
        'shipment_id',
        'raw_status',
        'mapped_status',
        'description',
        'location',
        'occurred_at',
        'raw_payload',
        'dedup_hash',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'mapped_status' => ShipmentStatus::class,
            'occurred_at' => 'immutable_datetime',
            'raw_payload' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Shipment, $this>
     */
    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }
}

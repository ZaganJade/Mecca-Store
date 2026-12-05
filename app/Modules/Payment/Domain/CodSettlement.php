<?php

namespace App\Modules\Payment\Domain;

use App\Modules\Order\Domain\Order;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $payment_id
 * @property int $order_id
 * @property string|null $courier_code
 * @property int $expected_amount
 * @property int|null $collected_amount
 * @property int|null $settled_amount
 * @property int $discrepancy_amount
 * @property CodSettlementStatus $status
 * @property string|null $settlement_reference
 * @property CarbonImmutable|null $collected_at
 * @property CarbonImmutable|null $settled_at
 * @property string|null $discrepancy_reason
 * @property string|null $reconciliation_notes
 * @property int|null $recorded_by
 * @property int|null $reconciled_by
 * @property CarbonImmutable|null $reconciled_at
 * @property-read Payment $payment
 * @property-read Order $order
 */
class CodSettlement extends Model
{
    protected $table = 'cod_settlements';

    protected $fillable = [
        'payment_id',
        'order_id',
        'courier_code',
        'expected_amount',
        'collected_amount',
        'settled_amount',
        'discrepancy_amount',
        'status',
        'settlement_reference',
        'collected_at',
        'settled_at',
        'discrepancy_reason',
        'reconciliation_notes',
        'recorded_by',
        'reconciled_by',
        'reconciled_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expected_amount' => 'integer',
            'collected_amount' => 'integer',
            'settled_amount' => 'integer',
            'discrepancy_amount' => 'integer',
            'status' => CodSettlementStatus::class,
            'collected_at' => 'immutable_datetime',
            'settled_at' => 'immutable_datetime',
            'reconciled_at' => 'immutable_datetime',
        ];
    }

    public function transitionTo(CodSettlementStatus $target): void
    {
        CodSettlementTransition::assertAllowed($this->status, $target);
        $this->status = $target;
    }

    /**
     * @return BelongsTo<Payment, $this>
     */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}

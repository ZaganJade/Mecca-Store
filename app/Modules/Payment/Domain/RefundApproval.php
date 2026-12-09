<?php

namespace App\Modules\Payment\Domain;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $payment_id
 * @property int|null $return_id
 * @property string|null $return_number
 * @property string $idempotency_key
 * @property RefundChannel $channel
 * @property int $amount
 * @property int $threshold_snapshot
 * @property RefundApprovalStatus $status
 * @property string $reason
 * @property array<string, mixed>|null $manual_transfer_details
 * @property int|null $requested_by
 * @property int|null $decided_by
 * @property string|null $decision_notes
 * @property CarbonImmutable|null $decided_at
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 * @property-read Payment $payment
 * @property-read User|null $requester
 * @property-read User|null $decider
 * @property-read Refund|null $refund
 */
class RefundApproval extends Model
{
    protected $table = 'refund_approvals';

    protected $fillable = [
        'payment_id',
        'return_id',
        'return_number',
        'idempotency_key',
        'channel',
        'amount',
        'threshold_snapshot',
        'status',
        'reason',
        'manual_transfer_details',
        'requested_by',
        'decided_by',
        'decision_notes',
        'decided_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'channel' => RefundChannel::class,
            'status' => RefundApprovalStatus::class,
            'amount' => 'integer',
            'threshold_snapshot' => 'integer',
            'manual_transfer_details' => 'array',
            'decided_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<Payment, $this>
     */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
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

    /**
     * @return HasOne<Refund, $this>
     */
    public function refund(): HasOne
    {
        return $this->hasOne(Refund::class, 'refund_approval_id');
    }
}

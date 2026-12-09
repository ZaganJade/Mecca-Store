<?php

namespace App\Modules\Payment\Domain;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $refund_number
 * @property int $payment_id
 * @property int|null $return_id
 * @property string|null $return_number
 * @property int|null $refund_approval_id
 * @property int|null $reconciliation_item_id
 * @property string $idempotency_key
 * @property RefundChannel $channel
 * @property string $provider
 * @property string|null $provider_refund_ref
 * @property RefundStatus $status
 * @property int $amount
 * @property string $reason
 * @property array<string, mixed>|null $manual_transfer_details
 * @property string|null $manual_transfer_reference
 * @property int $attempt_count
 * @property string|null $failure_reason
 * @property int|null $requested_by
 * @property int|null $approved_by
 * @property CarbonImmutable|null $approved_at
 * @property CarbonImmutable|null $succeeded_at
 * @property CarbonImmutable|null $failed_at
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 * @property-read Payment $payment
 * @property-read RefundApproval|null $approval
 * @property-read ReconciliationItem|null $reconciliationItem
 * @property-read User|null $requester
 * @property-read User|null $approver
 */
class Refund extends Model
{
    protected $table = 'refunds';

    protected $fillable = [
        'refund_number',
        'payment_id',
        'return_id',
        'return_number',
        'refund_approval_id',
        'reconciliation_item_id',
        'idempotency_key',
        'channel',
        'provider',
        'provider_refund_ref',
        'status',
        'amount',
        'reason',
        'manual_transfer_details',
        'manual_transfer_reference',
        'attempt_count',
        'failure_reason',
        'requested_by',
        'approved_by',
        'approved_at',
        'succeeded_at',
        'failed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'channel' => RefundChannel::class,
            'status' => RefundStatus::class,
            'amount' => 'integer',
            'attempt_count' => 'integer',
            'manual_transfer_details' => 'array',
            'approved_at' => 'immutable_datetime',
            'succeeded_at' => 'immutable_datetime',
            'failed_at' => 'immutable_datetime',
        ];
    }

    public function canTransitionTo(RefundStatus $target): bool
    {
        return RefundTransition::canTransition($this->status, $target);
    }

    public function transitionTo(RefundStatus $target, ?string $failureReason = null): void
    {
        RefundTransition::assertAllowed($this->status, $target);

        $this->status = $target;

        if ($target === RefundStatus::Succeeded) {
            $this->succeeded_at = CarbonImmutable::now();
            $this->failed_at = null;
            $this->failure_reason = null;
        } elseif ($target === RefundStatus::Failed) {
            $this->failed_at = CarbonImmutable::now();
            $this->failure_reason = $failureReason;
        } elseif ($target === RefundStatus::Processing) {
            $this->failed_at = null;
            $this->failure_reason = null;
        }
    }

    /**
     * @return BelongsTo<Payment, $this>
     */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    /**
     * @return BelongsTo<RefundApproval, $this>
     */
    public function approval(): BelongsTo
    {
        return $this->belongsTo(RefundApproval::class, 'refund_approval_id');
    }

    /**
     * @return BelongsTo<ReconciliationItem, $this>
     */
    public function reconciliationItem(): BelongsTo
    {
        return $this->belongsTo(ReconciliationItem::class, 'reconciliation_item_id');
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
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}

<?php

namespace App\Modules\Payment\Domain;

use App\Modules\Order\Domain\Order;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $order_id
 * @property string $provider
 * @property string $method
 * @property PaymentStatus $status
 * @property int $amount
 * @property int $refunded_amount
 * @property string $idempotency_key
 * @property string|null $provider_ref
 * @property string|null $payment_url
 * @property array<string, mixed>|null $instructions
 * @property CarbonImmutable|null $expires_at
 * @property CarbonImmutable|null $paid_at
 * @property string|null $failure_reason
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 */
class Payment extends Model
{
    protected $table = 'payments';

    protected $fillable = [
        'order_id',
        'provider',
        'method',
        'status',
        'amount',
        'refunded_amount',
        'idempotency_key',
        'provider_ref',
        'payment_url',
        'instructions',
        'expires_at',
        'paid_at',
        'failure_reason',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => PaymentStatus::class,
            'amount' => 'integer',
            'refunded_amount' => 'integer',
            'instructions' => 'array',
            'expires_at' => 'immutable_datetime',
            'paid_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function canTransitionTo(PaymentStatus $target): bool
    {
        return PaymentTransition::canTransition($this->status, $target);
    }

    public function transitionTo(PaymentStatus $target, ?string $failureReason = null): void
    {
        PaymentTransition::assertAllowed($this->status, $target);

        $this->status = $target;

        if ($target === PaymentStatus::Paid && $this->paid_at === null) {
            $this->paid_at = CarbonImmutable::now();
        }

        if ($failureReason !== null) {
            $this->failure_reason = $failureReason;
        }
    }

    public function eligibleRefundAmount(): int
    {
        if (! $this->status->isPaidLike()) {
            return 0;
        }

        return max(0, $this->amount - $this->refunded_amount);
    }
}

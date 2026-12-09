<?php

namespace App\Modules\Payment\Domain;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int|null $payment_id
 * @property int|null $payment_event_id
 * @property string $provider
 * @property string|null $provider_ref
 * @property string $reason
 * @property int|null $expected_amount
 * @property int|null $received_amount
 * @property string $status
 * @property string|null $notes
 * @property int|null $resolved_by
 * @property CarbonImmutable|null $resolved_at
 */
class ReconciliationItem extends Model
{
    public const STATUS_OPEN = 'open';

    public const STATUS_RESOLVED = 'resolved';

    public const STATUS_DISMISSED = 'dismissed';

    public const REASON_AMOUNT_MISMATCH = 'amount_mismatch';

    public const REASON_REFERENCE_NOT_FOUND = 'reference_not_found';

    public const REASON_LATE_PAYMENT = 'late_payment';

    public const REASON_COD_DISCREPANCY = 'cod_discrepancy';

    public const REASON_REFUND_FAILED = 'refund_failed';

    /** Rekonsiliasi periodik: provider melaporkan paid, status internal belum paid (AC-6.5). */
    public const REASON_PROVIDER_PAID = 'provider_paid';

    protected $table = 'reconciliation_items';

    protected $fillable = [
        'payment_id',
        'payment_event_id',
        'provider',
        'provider_ref',
        'reason',
        'expected_amount',
        'received_amount',
        'status',
        'notes',
        'resolved_by',
        'resolved_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expected_amount' => 'integer',
            'received_amount' => 'integer',
            'resolved_at' => 'immutable_datetime',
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
     * @return BelongsTo<PaymentEvent, $this>
     */
    public function paymentEvent(): BelongsTo
    {
        return $this->belongsTo(PaymentEvent::class);
    }
}

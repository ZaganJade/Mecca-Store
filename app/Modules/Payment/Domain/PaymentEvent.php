<?php

namespace App\Modules\Payment\Domain;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $provider
 * @property string $provider_event_id
 * @property string|null $provider_ref
 * @property string $event_type
 * @property int|null $amount
 * @property CarbonImmutable|null $occurred_at
 * @property array<string, mixed> $payload
 * @property string $status
 * @property CarbonImmutable|null $processed_at
 * @property string|null $error_message
 */
class PaymentEvent extends Model
{
    public const STATUS_RECEIVED = 'received';

    public const STATUS_PROCESSED = 'processed';

    public const STATUS_IGNORED = 'ignored';

    public const STATUS_FAILED = 'failed';

    protected $table = 'payment_events';

    protected $fillable = [
        'provider',
        'provider_event_id',
        'provider_ref',
        'event_type',
        'amount',
        'occurred_at',
        'payload',
        'status',
        'processed_at',
        'error_message',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'occurred_at' => 'immutable_datetime',
            'payload' => 'array',
            'processed_at' => 'immutable_datetime',
        ];
    }
}

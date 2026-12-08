<?php

namespace App\Modules\Return\Domain;

use Carbon\CarbonImmutable;
use Database\Factories\ReturnCaseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $return_number
 * @property int $order_id
 * @property int $customer_id
 * @property ReturnStatus $status
 * @property string $reason_code
 * @property string $reason
 * @property string $requested_resolution
 * @property string|null $resolution
 * @property bool|null $requires_physical_return
 * @property string|null $inspection_result
 * @property string|null $restock_decision
 * @property string|null $return_awb
 * @property string|null $decision_reason
 * @property CarbonImmutable $delivered_at
 * @property CarbonImmutable $window_expires_at
 * @property CarbonImmutable|null $response_due_at
 * @property CarbonImmutable|null $ship_back_due_at
 * @property int $info_request_evidence_count
 * @property string|null $resolution_reference
 * @property CarbonImmutable|null $resolution_completed_at
 */
#[Fillable(['return_number', 'order_id', 'customer_id', 'status', 'reason_code', 'reason', 'requested_resolution', 'delivered_at', 'window_expires_at'])]
class ReturnCase extends Model
{
    /** @use HasFactory<ReturnCaseFactory> */
    use HasFactory;

    protected $table = 'returns';

    protected static function newFactory(): ReturnCaseFactory
    {
        return ReturnCaseFactory::new();
    }

    public function getRouteKeyName(): string
    {
        return 'return_number';
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => ReturnStatus::class, 'requires_physical_return' => 'boolean',
            'delivered_at' => 'immutable_datetime', 'window_expires_at' => 'immutable_datetime',
            'response_due_at' => 'immutable_datetime', 'ship_back_due_at' => 'immutable_datetime',
            'info_request_evidence_count' => 'integer', 'resolution_completed_at' => 'immutable_datetime',
        ];
    }

    /** @return HasMany<ReturnItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(ReturnItem::class, 'return_id');
    }

    /** @return HasMany<ReturnEvidence, $this> */
    public function evidence(): HasMany
    {
        return $this->hasMany(ReturnEvidence::class, 'return_id');
    }

    /** @return HasMany<ReturnStatusHistory, $this> */
    public function history(): HasMany
    {
        return $this->hasMany(ReturnStatusHistory::class, 'return_id')->orderBy('id');
    }

    /** @return HasMany<ReturnInspection, $this> */
    public function inspections(): HasMany
    {
        return $this->hasMany(ReturnInspection::class, 'return_id')->whereNotNull('return_item_id');
    }

    /** @return HasMany<ReturnReplacement, $this> */
    public function replacements(): HasMany
    {
        return $this->hasMany(ReturnReplacement::class, 'return_id')->orderBy('id');
    }
}

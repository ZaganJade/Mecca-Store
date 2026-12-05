<?php

namespace App\Modules\Payment\Http\Resources;

use App\Modules\Payment\Domain\CodSettlement;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin CodSettlement
 */
final class CodSettlementResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'payment_id' => $this->payment_id,
            'order_id' => $this->order_id,
            'order_number' => $this->order->order_number ?? sprintf('#%d', $this->order_id),
            'provider_ref' => $this->payment->provider_ref,
            'payment_status' => $this->payment->status->value,
            'courier_code' => $this->courier_code,
            'expected_amount' => $this->expected_amount,
            'collected_amount' => $this->collected_amount,
            'settled_amount' => $this->settled_amount,
            'discrepancy_amount' => $this->discrepancy_amount,
            'status' => $this->status->value,
            'settlement_reference' => $this->settlement_reference,
            'discrepancy_reason' => $this->discrepancy_reason,
            'reconciliation_notes' => $this->reconciliation_notes,
            'collected_at' => $this->collected_at?->toIso8601String(),
            'settled_at' => $this->settled_at?->toIso8601String(),
            'reconciled_at' => $this->reconciled_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}

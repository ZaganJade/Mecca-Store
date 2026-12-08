<?php

namespace App\Modules\Return\Http\Resources;

use App\Modules\Return\Domain\ReturnCase;
use App\Modules\Return\Domain\ReturnEvidence;
use App\Modules\Return\Domain\ReturnItem;
use App\Modules\Return\Domain\ReturnStatus;
use App\Modules\Return\Domain\ReturnStatusHistory;
use App\Modules\Return\Infrastructure\EvidenceLinks;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ReturnCase */
class ReturnCaseResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'return_number' => $this->return_number, 'status' => $this->status->value, 'status_label' => $this->status->label(),
            'reason_code' => $this->reason_code, 'reason' => $this->reason,
            'requested_resolution' => $this->requested_resolution, 'resolution' => $this->resolution,
            'requires_physical_return' => $this->requires_physical_return, 'decision_reason' => $this->decision_reason,
            'return_awb' => $this->return_awb, 'window_expires_at' => $this->window_expires_at->toIso8601String(),
            'response_due_at' => $this->response_due_at?->toIso8601String(), 'ship_back_due_at' => $this->ship_back_due_at?->toIso8601String(),
            'items' => $this->items->map(fn (ReturnItem $item): array => [
                'id' => $item->id, 'sku' => $item->sku, 'name' => $item->product_name,
                'quantity' => $item->quantity, 'eligible_item_amount' => $item->eligible_item_amount,
            ])->values()->all(),
            'evidence' => $this->evidence->map(fn (ReturnEvidence $evidence): array => [
                'id' => $evidence->id, 'url' => app(EvidenceLinks::class)->temporary($evidence),
            ])->values()->all(),
            'history' => $this->history->map(fn (ReturnStatusHistory $history): array => [
                'transition' => $history->transition, 'status' => $history->to_status, 'reason' => $history->reason,
                'status_label' => ReturnStatus::from($history->to_status)->label(),
                'occurred_at' => $history->getAttribute('created_at')->toIso8601String(),
            ])->values()->all(),
        ];
    }
}

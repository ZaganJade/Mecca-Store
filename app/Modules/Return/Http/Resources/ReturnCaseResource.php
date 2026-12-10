<?php

namespace App\Modules\Return\Http\Resources;

use App\Modules\Administration\Contracts\Settings;
use App\Modules\Inventory\Contracts\ReturnRestocks;
use App\Modules\Return\Domain\ReturnCase;
use App\Modules\Return\Domain\ReturnEvidence;
use App\Modules\Return\Domain\ReturnItem;
use App\Modules\Return\Domain\ReturnReplacement;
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
        $owner = $request->user()?->id === $this->customer_id;
        $staff = $request->user()?->can('access-admin') ?? false;
        $items = $this->items->map(function (ReturnItem $item) use ($staff): array {
            $inspection = $item->inspection;
            $receipt = $inspection?->allowsRestock() ? app(ReturnRestocks::class)->forInspection($inspection->id) : null;

            return [
                'id' => $item->id, 'sku' => $item->sku, 'name' => $item->product_name,
                'quantity' => $item->quantity, 'eligible_item_amount' => $item->eligible_item_amount,
                'inspection' => $inspection === null ? null : [
                    'result' => $inspection->result->value, 'result_label' => $inspection->result->label(),
                    'notes' => $inspection->notes, 'restocked' => $receipt !== null,
                    'restock_pending' => $inspection->allowsRestock() && $receipt === null,
                    'movement_reference' => $staff && $receipt !== null ? 'MOV-'.$receipt->movementId : null,
                ],
            ];
        })->values()->all();

        return [
            'return_number' => $this->return_number, 'status' => $this->status->value, 'status_label' => $this->status->label(),
            'reason_code' => $this->reason_code, 'reason' => $this->reason,
            'requested_resolution' => $this->requested_resolution, 'resolution' => $this->resolution,
            'requires_physical_return' => $this->requires_physical_return, 'decision_reason' => $this->decision_reason,
            'inspection_result' => $this->inspection_result, 'restock_decision' => $this->restock_decision,
            'resolution_reference' => $this->resolution_reference,
            'restock_pending' => collect($items)->contains(fn (array $item): bool => $item['inspection']['restock_pending'] ?? false),
            'upload_limits' => [
                'max_files' => (int) app(Settings::class)->get('upload.max_files'),
                'max_mb' => (int) app(Settings::class)->get('upload.max_mb'),
            ],
            'actions' => [
                'reply' => $owner && $this->status === ReturnStatus::NeedInformation && $this->response_due_at?->isFuture() === true,
                'ship_back' => $owner && $this->status === ReturnStatus::Approved && $this->requires_physical_return === true && $this->ship_back_due_at?->isFuture() === true,
                'cancel' => $owner && in_array($this->status, [ReturnStatus::Submitted, ReturnStatus::NeedInformation, ReturnStatus::Approved], true) && $this->return_awb === null,
                'review' => $staff && $this->status === ReturnStatus::Submitted,
                'receive' => $staff && $this->status === ReturnStatus::InTransit,
                'inspect' => $staff && $this->status === ReturnStatus::Received && $this->requires_physical_return === true,
                'prepare_replacement' => $staff && $this->status === ReturnStatus::Inspected
                    && $this->resolution === 'replacement' && $this->replacements->isEmpty(),
            ],
            'return_awb' => $this->return_awb, 'window_expires_at' => $this->window_expires_at->toIso8601String(),
            'response_due_at' => $this->response_due_at?->toIso8601String(), 'ship_back_due_at' => $this->ship_back_due_at?->toIso8601String(),
            'items' => $items,
            'evidence' => $this->evidence->map(fn (ReturnEvidence $evidence): array => [
                'id' => $evidence->id, 'url' => app(EvidenceLinks::class)->temporary($evidence),
            ])->values()->all(),
            'history' => $this->history->map(fn (ReturnStatusHistory $history): array => [
                'transition' => $history->transition, 'status' => $history->to_status, 'reason' => $history->reason,
                'status_label' => ReturnStatus::from($history->to_status)->label(),
                'occurred_at' => $history->getAttribute('created_at')->toIso8601String(),
            ])->values()->all(),
            'replacements' => $this->replacements->map(fn (ReturnReplacement $replacement): array => [
                'replacement_number' => $replacement->replacement_number,
                'status' => $replacement->status->value, 'status_label' => $replacement->status->label(),
                'order_number' => $replacement->replacement_order_number,
                'shipment_reference' => $replacement->replacement_shipment_number,
                'movement_reference' => $replacement->movement_reference,
                'quantity' => $replacement->quantity,
            ])->values()->all(),
        ];
    }
}

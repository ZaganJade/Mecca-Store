<?php

namespace App\Modules\Payment\Http\Resources;

use App\Modules\Payment\Domain\RefundApproval;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin RefundApproval
 */
final class RefundApprovalResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var RefundApproval $approval */
        $approval = $this->resource;
        $payment = $approval->payment;

        return [
            'id' => $approval->id,
            'payment_id' => $approval->payment_id,
            'order_id' => $payment->order_id,
            'order_number' => $payment->order->order_number ?? '#'.$payment->order_id,
            'payment_method' => $payment->method,
            'return_id' => $approval->return_id,
            'return_number' => $approval->return_number,
            'idempotency_key' => $approval->idempotency_key,
            'channel' => $approval->channel->value,
            'channel_label' => $approval->channel->label(),
            'amount' => $approval->amount,
            'threshold_snapshot' => $approval->threshold_snapshot,
            'status' => $approval->status->value,
            'reason' => $approval->reason,
            'manual_transfer_details' => $approval->manual_transfer_details,
            'requested_by_name' => $approval->requester?->name,
            'decided_by_name' => $approval->decider?->name,
            'decision_notes' => $approval->decision_notes,
            'decided_at' => $approval->decided_at?->setTimezone('Asia/Jakarta')->toIso8601String(),
            'created_at' => $approval->created_at->setTimezone('Asia/Jakarta')->toIso8601String(),
        ];
    }
}

<?php

namespace App\Modules\Payment\Http\Resources;

use App\Modules\Payment\Domain\Refund;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Refund
 */
final class RefundResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Refund $refund */
        $refund = $this->resource;
        $payment = $refund->payment;

        return [
            'id' => $refund->id,
            'refund_number' => $refund->refund_number,
            'payment_id' => $refund->payment_id,
            'order_id' => $payment->order_id,
            'order_number' => $payment->order->order_number ?? '#'.$payment->order_id,
            'payment_method' => $payment->method,
            'payment_status' => $payment->status->value,
            'return_id' => $refund->return_id,
            'return_number' => $refund->return_number,
            'idempotency_key' => $refund->idempotency_key,
            'channel' => $refund->channel->value,
            'channel_label' => $refund->channel->label(),
            'provider' => $refund->provider,
            'provider_refund_ref' => $refund->provider_refund_ref,
            'manual_transfer_reference' => $refund->manual_transfer_reference,
            'manual_transfer_details' => $refund->manual_transfer_details,
            'status' => $refund->status->value,
            'status_label' => $refund->status->label(),
            'amount' => $refund->amount,
            'reason' => $refund->reason,
            'attempt_count' => $refund->attempt_count,
            'failure_reason' => $refund->failure_reason,
            'reconciliation_item_id' => $refund->reconciliation_item_id,
            'reconciliation_status' => $refund->reconciliationItem?->status,
            'requested_by_name' => $refund->requester?->name,
            'approved_by_name' => $refund->approver?->name,
            'approved_at' => $refund->approved_at?->setTimezone('Asia/Jakarta')->toIso8601String(),
            'succeeded_at' => $refund->succeeded_at?->setTimezone('Asia/Jakarta')->toIso8601String(),
            'failed_at' => $refund->failed_at?->setTimezone('Asia/Jakarta')->toIso8601String(),
            'created_at' => $refund->created_at->setTimezone('Asia/Jakarta')->toIso8601String(),
        ];
    }
}

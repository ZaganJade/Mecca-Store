<?php

namespace App\Modules\Payment\Http\Resources;

use App\Modules\Order\Domain\OrderStatus;
use App\Modules\Payment\Domain\PaymentStatus;
use App\Modules\Payment\Domain\ReconciliationItem;
use App\Support\JakartaTime;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ReconciliationItem */
final class ReconciliationItemResource extends JsonResource
{
    /** @return array<string, bool|int|string|null> */
    public function toArray(Request $request): array
    {
        $payment = $this->payment;

        return [
            'id' => $this->id,
            'reason' => $this->reason,
            'provider' => $this->provider,
            'provider_ref' => $this->provider_ref,
            'payment_id' => $this->payment_id,
            'payment_status' => $payment?->status->value,
            'order_number' => $payment?->order?->order_number,
            'expected_amount' => $this->expected_amount,
            'received_amount' => $this->received_amount,
            'notes' => $this->notes,
            // Sama dengan guard ResolveReconciliationItem; server tetap memeriksa ulang.
            'can_mark_paid' => $this->reason !== ReconciliationItem::REASON_COD_DISCREPANCY
                && $payment?->status === PaymentStatus::UnderReview
                && $payment->order?->status === OrderStatus::PendingPayment,
            'created_at' => JakartaTime::format($this->created_at),
        ];
    }
}

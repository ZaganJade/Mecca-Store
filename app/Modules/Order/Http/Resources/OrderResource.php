<?php

namespace App\Modules\Order\Http\Resources;

use App\Modules\Order\Domain\Order;
use App\Modules\Order\Domain\OrderStatusHistory;
use App\Support\JakartaTime;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Detail order. Semua angka berasal dari snapshot order (BRULE-02); client hanya memformat.
 *
 * @mixin Order
 */
class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'order_number' => $this->order_number,
            'invoice_number' => $this->invoice_number,
            'kind' => $this->kind->value,
            'kind_label' => $this->kind->label(),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'payment_method' => $this->payment_method->value,
            'customer_name' => $this->customer_name,
            'customer_email' => $this->customer_email,
            'customer_phone' => $this->customer_phone,
            'shipping_address' => $this->shipping_address,
            'subtotal' => $this->subtotal,
            'discount_total' => $this->discount_total,
            'shipping_fee' => $this->shipping_fee,
            'total' => $this->total,
            'placed_at' => $this->placed_at->toIso8601String(),
            'placed_at_display' => JakartaTime::format($this->placed_at),
            'expires_at_display' => JakartaTime::format($this->expires_at),
            'items' => OrderItemResource::collection($this->whenLoaded('items'))->resolve(),
            'history' => $this->whenLoaded('statusHistories', fn () => $this->statusHistories
                ->map(fn (OrderStatusHistory $history) => [
                    'id' => $history->id,
                    'transition' => $history->transition->value,
                    'to_status' => $history->to_status->value,
                    'to_status_label' => $history->to_status->label(),
                    'actor_type' => $history->actor_type->value,
                    'reason' => $history->reason,
                    'is_exception' => $history->is_exception,
                    'created_at_display' => JakartaTime::format($history->created_at),
                ])
                ->values()
                ->all()),
        ];
    }
}

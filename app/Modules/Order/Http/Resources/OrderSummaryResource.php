<?php

namespace App\Modules\Order\Http\Resources;

use App\Modules\Order\Domain\Order;
use App\Support\JakartaTime;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Baris daftar order (riwayat pelanggan dan daftar admin).
 *
 * @mixin Order
 */
class OrderSummaryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'order_number' => $this->order_number,
            'invoice_number' => $this->invoice_number,
            'customer_name' => $this->customer_name,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'payment_method' => $this->payment_method->value,
            'total' => $this->total,
            'items_count' => $this->whenCounted('items'),
            'placed_at' => $this->placed_at->toIso8601String(),
            'placed_at_display' => JakartaTime::format($this->placed_at),
        ];
    }
}

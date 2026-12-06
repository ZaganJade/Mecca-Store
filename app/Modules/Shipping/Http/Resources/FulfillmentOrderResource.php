<?php

namespace App\Modules\Shipping\Http\Resources;

use App\Modules\Order\Domain\Order;
use App\Modules\Shipping\Domain\Shipment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class FulfillmentOrderResource extends JsonResource
{
    public function __construct(
        private readonly Order $orderModel,
        private readonly ?Shipment $shipment,
        private readonly ?string $paymentStatus,
    ) {
        parent::__construct($orderModel);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->orderModel->id,
            'order_number' => $this->orderModel->order_number,
            'customer_name' => $this->orderModel->customer_name,
            'customer_email' => $this->orderModel->customer_email,
            'customer_phone' => $this->orderModel->customer_phone,
            'payment_method' => $this->orderModel->payment_method->value,
            'payment_status' => $this->paymentStatus,
            'status' => $this->orderModel->status->value,
            'status_label' => $this->orderModel->status->label(),
            'can_cancel_regular' => ! $this->orderModel->status->isFinal() && ! $this->orderModel->status->isAfterShipped(),
            'total' => $this->orderModel->total,
            'shipping_fee' => $this->orderModel->shipping_fee,
            'placed_at' => $this->orderModel->placed_at->toIso8601String(),
            'shipment' => $this->shipment === null ? null : [
                'id' => $this->shipment->id,
                'courier' => $this->shipment->courier,
                'service' => $this->shipment->service,
                'awb' => $this->shipment->awb,
                'label_url' => $this->shipment->label_url,
                'status' => $this->shipment->status->value,
                'status_label' => $this->shipment->status->label(),
                'packing_notes' => $this->shipment->packing_notes,
                'handover_notes' => $this->shipment->handover_notes,
                'failure_reason' => $this->shipment->failure_reason,
                'packed_at' => $this->shipment->packed_at?->toIso8601String(),
                'label_created_at' => $this->shipment->label_created_at?->toIso8601String(),
                'handed_over_at' => $this->shipment->handed_over_at?->toIso8601String(),
                'delivered_at' => $this->shipment->delivered_at?->toIso8601String(),
                'failed_at' => $this->shipment->failed_at?->toIso8601String(),
            ],
        ];
    }
}

<?php

namespace App\Modules\Shipping\Http\Resources;

use App\Modules\Order\Domain\Order;
use App\Modules\Order\Domain\OrderStatus;
use App\Modules\Shipping\Domain\Shipment;
use App\Modules\Shipping\Domain\ShipmentStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class CustomerTrackingResource extends JsonResource
{
    public function __construct(
        private readonly Order $orderModel,
        private readonly ?Shipment $shipment,
    ) {
        parent::__construct($orderModel);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $timeline = [];

        if ($this->shipment !== null) {
            foreach ($this->shipment->trackingEvents as $event) {
                $timeline[] = [
                    'id' => $event->id,
                    'status' => $event->mapped_status->value,
                    'status_label' => $this->friendlyShipmentLabel($event->mapped_status),
                    'description' => $event->description,
                    'location' => $event->location,
                    'occurred_at' => $event->occurred_at->toIso8601String(),
                ];
            }
        }

        return [
            'order_number' => $this->orderModel->order_number,
            'customer_name' => $this->orderModel->customer_name,
            'payment_method' => $this->orderModel->payment_method->value,
            'status' => $this->orderModel->status->value,
            'status_label' => $this->orderModel->status->label(),
            'status_description' => $this->friendlyOrderDescription($this->orderModel->status),
            'placed_at' => $this->orderModel->placed_at->toIso8601String(),
            'shipment' => $this->shipment === null ? null : [
                'courier' => strtoupper($this->shipment->courier),
                'service' => $this->shipment->service,
                'awb' => $this->shipment->awb,
                'status' => $this->shipment->status->value,
                'status_label' => $this->friendlyShipmentLabel($this->shipment->status),
                'packed_at' => $this->shipment->packed_at?->toIso8601String(),
                'handed_over_at' => $this->shipment->handed_over_at?->toIso8601String(),
                'delivered_at' => $this->shipment->delivered_at?->toIso8601String(),
            ],
            'timeline' => $timeline,
        ];
    }

    private function friendlyOrderDescription(OrderStatus $status): string
    {
        return match ($status) {
            OrderStatus::PendingPayment => 'Menunggu pembayaran sebelum pesanan diproses.',
            OrderStatus::Confirmed => 'Pesanan sudah dikonfirmasi dan menunggu antrean pengemasan.',
            OrderStatus::Processing => 'Tim kami sedang menyiapkan barang pesanan Anda.',
            OrderStatus::Packed => 'Pesanan sudah dikemas rapi dan menunggu penjemputan kurir.',
            OrderStatus::Shipped => 'Paket sedang dalam perjalanan bersama kurir menuju alamat Anda.',
            OrderStatus::Delivered, OrderStatus::Completed => 'Paket telah sampai di alamat tujuan.',
            OrderStatus::DeliveryFailed => 'Kurir mengalami kendala saat mengantar paket Anda.',
            OrderStatus::ReturningToSender => 'Paket sedang dalam perjalanan kembali ke toko kami.',
            OrderStatus::ReturnedToSender => 'Paket telah diterima kembali oleh toko.',
            default => 'Status pesanan: '.$status->label().'.',
        };
    }

    private function friendlyShipmentLabel(ShipmentStatus $status): string
    {
        return match ($status) {
            ShipmentStatus::LabelCreated => 'Paket Dikemas & Resi Dibuat',
            ShipmentStatus::PickedUp => 'Diserahkan ke Kurir',
            ShipmentStatus::InTransit => 'Dalam Perjalanan',
            ShipmentStatus::OutForDelivery => 'Sedang Diantar Kurir',
            ShipmentStatus::Delivered => 'Paket Diterima',
            ShipmentStatus::Failed => 'Kendala Pengiriman',
            ShipmentStatus::ReturningToSender => 'Kembali ke Toko',
            ShipmentStatus::ReturnedToSender => 'Diterima Kembali di Toko',
        };
    }
}

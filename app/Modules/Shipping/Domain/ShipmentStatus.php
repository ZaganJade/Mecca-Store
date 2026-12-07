<?php

namespace App\Modules\Shipping\Domain;

enum ShipmentStatus: string
{
    case LabelCreated = 'label_created';
    case PickedUp = 'picked_up';
    case InTransit = 'in_transit';
    case OutForDelivery = 'out_for_delivery';
    case Delivered = 'delivered';
    case Failed = 'failed';
    case ReturningToSender = 'returning_to_sender';
    case ReturnedToSender = 'returned_to_sender';

    public function label(): string
    {
        return match ($this) {
            self::LabelCreated => 'Label dibuat',
            self::PickedUp => 'Diserahkan ke kurir',
            self::InTransit => 'Dalam perjalanan',
            self::OutForDelivery => 'Diantar kurir',
            self::Delivered => 'Terkirim',
            self::Failed => 'Gagal kirim',
            self::ReturningToSender => 'Kembali ke toko',
            self::ReturnedToSender => 'Diterima kembali',
        };
    }
}

<?php

namespace App\Modules\Return\Domain;

enum ReturnStatus: string
{
    case Submitted = 'submitted';
    case NeedInformation = 'need_information';
    case Approved = 'approved';
    case InTransit = 'in_transit';
    case Received = 'received';
    case Inspected = 'inspected';
    case Completed = 'completed';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';
    case Expired = 'expired';

    public function isFinal(): bool
    {
        return in_array($this, [self::Completed, self::Rejected, self::Cancelled, self::Expired], true);
    }

    public function label(): string
    {
        return match ($this) {
            self::Submitted => 'Diajukan', self::NeedInformation => 'Butuh informasi',
            self::Approved => 'Disetujui', self::InTransit => 'Barang dikirim balik',
            self::Received => 'Diterima toko', self::Inspected => 'Diinspeksi',
            self::Completed => 'Selesai', self::Rejected => 'Ditolak',
            self::Cancelled => 'Dibatalkan', self::Expired => 'Kedaluwarsa',
        };
    }
}

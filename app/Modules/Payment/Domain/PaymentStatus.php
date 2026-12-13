<?php

namespace App\Modules\Payment\Domain;

enum PaymentStatus: string
{
    case Initiated = 'initiated';
    case Pending = 'pending';
    case Paid = 'paid';
    case Failed = 'failed';
    case Expired = 'expired';
    case Cancelled = 'cancelled';
    case UnderReview = 'under_review';
    case PartiallyRefunded = 'partially_refunded';
    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::Initiated => 'Disiapkan',
            self::Pending => 'Menunggu pembayaran',
            self::Paid => 'Lunas',
            self::Failed => 'Gagal',
            self::Expired => 'Kedaluwarsa',
            self::Cancelled => 'Dibatalkan',
            self::UnderReview => 'Sedang ditinjau',
            self::PartiallyRefunded => 'Refund sebagian',
            self::Refunded => 'Refund penuh',
        };
    }

    public function isTerminal(): bool
    {
        return $this === self::Refunded;
    }

    public function isPaidLike(): bool
    {
        return in_array($this, [
            self::Paid,
            self::PartiallyRefunded,
            self::Refunded,
        ], true);
    }
}

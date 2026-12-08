<?php

namespace App\Modules\Pricing\Domain;

/**
 * Status approval `price_below_floor` oleh owner (AD-2, BRULE-13, FR-030).
 */
enum PriceApprovalStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function isFinal(): bool
    {
        return $this !== self::Pending;
    }

    public function canMoveTo(self $next): bool
    {
        return $this === self::Pending && $next !== self::Pending;
    }

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu approval',
            self::Approved => 'Disetujui',
            self::Rejected => 'Ditolak',
        };
    }
}

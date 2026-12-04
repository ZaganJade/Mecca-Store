<?php

namespace App\Modules\Return\Domain;

/**
 * Status replacement barang retur (FR-037).
 *
 * Replacement adalah jalur alternatif refund: pelanggan menerima barang pengganti
 * dengan order, shipment, dan movement **sendiri** (BRULE-22).
 */
enum ReplacementStatus: string
{
    case Requested = 'requested';
    case Approved = 'approved';
    case Shipped = 'shipped';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Requested => 'Diajukan',
            self::Approved => 'Disetujui',
            self::Shipped => 'Dikirim',
            self::Completed => 'Selesai',
            self::Cancelled => 'Dibatalkan',
        };
    }

    /**
     * @return list<ReplacementStatus>
     */
    public function allowedNext(): array
    {
        return match ($this) {
            self::Requested => [self::Approved, self::Cancelled],
            self::Approved => [self::Shipped, self::Cancelled],
            self::Shipped => [self::Completed],
            self::Completed, self::Cancelled => [],
        };
    }

    public function canMoveTo(ReplacementStatus $next): bool
    {
        return in_array($next, $this->allowedNext(), true);
    }

    public function isFinal(): bool
    {
        return $this->allowedNext() === [];
    }
}

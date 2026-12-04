<?php

namespace App\Modules\Inventory\Domain;

/**
 * Status stock opname (FSD 5.3.6, FR-024). Review/approval adalah aksi, bukan
 * status tambahan. Hanya `applied` yang mengubah saldo lewat movement ADJUST.
 */
enum StockOpnameStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case PendingApproval = 'pending_approval';
    case Applied = 'applied';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Submitted => 'Diajukan',
            self::PendingApproval => 'Menunggu persetujuan',
            self::Applied => 'Diterapkan',
            self::Rejected => 'Ditolak',
            self::Cancelled => 'Dibatalkan',
        };
    }

    /**
     * Transisi yang diizinkan. Owner memutuskan dari `submitted`/`pending_approval`.
     *
     * @return list<StockOpnameStatus>
     */
    public function allowedNext(): array
    {
        return match ($this) {
            self::Draft => [self::Submitted, self::Cancelled],
            self::Submitted, self::PendingApproval => [self::Applied, self::Rejected, self::Cancelled],
            self::Applied, self::Rejected, self::Cancelled => [],
        };
    }

    public function canMoveTo(StockOpnameStatus $next): bool
    {
        return in_array($next, $this->allowedNext(), true);
    }

    /**
     * Status akhir: tidak ada mutasi saldo lagi setelah ini.
     */
    public function isFinal(): bool
    {
        return $this->allowedNext() === [];
    }
}

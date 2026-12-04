<?php

namespace App\Modules\Customer\Domain;

/**
 * Status agen FSD 5.3.6. Review/approval adalah aksi, bukan status tambahan.
 */
enum AgentStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Suspended = 'suspended';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu review',
            self::Active => 'Aktif',
            self::Suspended => 'Ditangguhkan',
            self::Rejected => 'Ditolak',
        };
    }

    /**
     * @return list<AgentStatus>
     */
    public function allowedNext(): array
    {
        return match ($this) {
            self::Pending => [self::Active, self::Rejected],
            self::Active => [self::Suspended],
            self::Suspended => [self::Active],
            self::Rejected => [self::Pending],
        };
    }

    public function canMoveTo(AgentStatus $next): bool
    {
        return in_array($next, $this->allowedNext(), true);
    }
}

<?php

namespace App\Modules\Inventory\Domain;

/**
 * Jenis movement stok (DAT-13). Nilai mengikuti FSD: IN, OUT, RESERVE,
 * RELEASE, ADJUST, RETURN yang tercatat di ledger append-only.
 */
enum StockMovementType: string
{
    case In = 'IN';
    case Out = 'OUT';
    case Reserve = 'RESERVE';
    case Release = 'RELEASE';
    case Adjust = 'ADJUST';
    case Return = 'RETURN';

    public function label(): string
    {
        return match ($this) {
            self::In => 'Masuk',
            self::Out => 'Keluar',
            self::Reserve => 'Reservasi',
            self::Release => 'Lepas reservasi',
            self::Adjust => 'Penyesuaian',
            self::Return => 'Retur',
        };
    }
}

<?php

namespace App\Modules\Inventory\Domain;

/**
 * Status reservasi stok (DAT-12). Reservasi aktif menahan saldo sampai
 * di-commit saat pembayaran atau dilepas saat batal/expired.
 */
enum ReservationStatus: string
{
    case Active = 'active';
    case Released = 'released';
    case Committed = 'committed';
}

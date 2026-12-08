<?php

namespace App\Modules\Order\Domain;

/**
 * Jenis order. `replacement` adalah pemenuhan retur, bukan penjualan baru,
 * sehingga dikecualikan dari omzet/order count (BRULE-22, FR-037).
 */
enum OrderKind: string
{
    case Sale = 'sale';
    case Replacement = 'replacement';

    public function label(): string
    {
        return match ($this) {
            self::Sale => 'Penjualan',
            self::Replacement => 'Barang pengganti',
        };
    }

    public function isSale(): bool
    {
        return $this === self::Sale;
    }
}

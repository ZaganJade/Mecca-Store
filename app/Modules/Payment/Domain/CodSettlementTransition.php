<?php

namespace App\Modules\Payment\Domain;

use App\Modules\Payment\Domain\Exceptions\InvalidCodSettlementTransition;

/**
 * Matriks transisi status COD Settlement (UC-007, FSD 5.3.3):
 * - awaiting_collection -> collected (saat delivered) | failed (delivery_failed / RTS)
 * - collected -> settled (dana diterima toko & cocok dalam toleransi) | discrepancy (selisih / belum disetor)
 * - discrepancy -> settled (hanya melalui rekonsiliasi)
 */
final class CodSettlementTransition
{
    /**
     * @var array<string, list<string>>
     */
    private const MATRIX = [
        'awaiting_collection' => ['collected', 'failed'],
        'collected' => ['settled', 'discrepancy'],
        'discrepancy' => ['settled'],
        'settled' => [],
        'failed' => [],
    ];

    public static function canTransition(CodSettlementStatus $from, CodSettlementStatus $to): bool
    {
        return in_array($to->value, self::MATRIX[$from->value], true);
    }

    public static function assertAllowed(CodSettlementStatus $from, CodSettlementStatus $to): void
    {
        if (! self::canTransition($from, $to)) {
            throw InvalidCodSettlementTransition::fromTo($from, $to);
        }
    }
}

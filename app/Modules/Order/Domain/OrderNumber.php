<?php

namespace App\Modules\Order\Domain;

use Carbon\CarbonImmutable;

/**
 * Nomor referensi publik order (BRULE-01, AD-10), terpisah dari primary key.
 *
 * Format: ORD-YYYYMMDD-XXXXXX, tanggal dalam Asia/Jakarta dan enam karakter
 * acak tanpa huruf yang mudah tertukar (0/O, 1/I/L).
 */
final class OrderNumber
{
    private const ALPHABET = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

    public static function generate(CarbonImmutable $placedAt): string
    {
        $suffix = '';

        for ($i = 0; $i < 6; $i++) {
            $suffix .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }

        return 'ORD-'.$placedAt->setTimezone('Asia/Jakarta')->format('Ymd').'-'.$suffix;
    }

    /**
     * Nomor invoice mengikuti nomor order agar mudah dicocokkan (INV-YYYYMMDD-XXXXXX).
     */
    public static function invoiceFor(string $orderNumber): string
    {
        return 'INV-'.substr($orderNumber, 4);
    }

    public static function isValid(string $value): bool
    {
        return preg_match('/^ORD-\d{8}-['.self::ALPHABET.']{6}$/', $value) === 1;
    }
}

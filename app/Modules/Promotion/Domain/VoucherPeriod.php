<?php

namespace App\Modules\Promotion\Domain;

use Carbon\CarbonImmutable;

/**
 * Konversi tanggal periode voucher dari input admin (Asia/Jakarta) ke UTC.
 *
 * Tanggal mulai berlaku sejak awal hari dan tanggal akhir sampai akhir hari,
 * sehingga periode yang dipilih admin inklusif (AD-10).
 */
final class VoucherPeriod
{
    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public static function fromInput(string $startsAt, string $endsAt): array
    {
        return [
            CarbonImmutable::parse($startsAt, 'Asia/Jakarta')->startOfDay()->utc(),
            CarbonImmutable::parse($endsAt, 'Asia/Jakarta')->endOfDay()->utc(),
        ];
    }
}

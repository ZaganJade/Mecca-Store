<?php

namespace App\Support;

use Carbon\CarbonInterface;

/**
 * Tampilan waktu untuk pengguna: zona Asia/Jakarta dan nama bulan bahasa Indonesia (AD-10).
 */
final class JakartaTime
{
    /**
     * @return ($time is null ? null : string)
     */
    public static function format(?CarbonInterface $time, string $format = 'd M Y, H.i'): ?string
    {
        return $time?->setTimezone('Asia/Jakarta')->settings(['locale' => 'id'])->translatedFormat($format);
    }
}

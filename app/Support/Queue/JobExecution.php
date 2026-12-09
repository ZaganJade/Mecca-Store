<?php

namespace App\Support\Queue;

use Closure;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Menjalankan efek job satu kali per kunci idempotensi (BRULE-06, AC-18.2).
 *
 * Kunci dan efek berada di satu transaksi (BRULE-29, AC-18.6): bila efek gagal,
 * kunci ikut di-rollback sehingga retry berikutnya dapat mencoba lagi. Efek yang
 * menyentuh order/stok/payment/refund tetap mengunci barisnya sendiri dengan
 * `lockForUpdate()` di dalam closure. Job yang sudah dijaga status (mis. expiry
 * reservasi) tidak perlu helper ini.
 */
final class JobExecution
{
    /** Batas indeks unik; kunci lebih panjang ditolak, bukan dipotong. */
    public const MAX_KEY_LENGTH = 191;

    /** @return bool true bila efek dijalankan, false bila kunci sudah pernah selesai */
    public static function once(string $key, Closure $effect): bool
    {
        if ($key === '' || strlen($key) > self::MAX_KEY_LENGTH) {
            throw new InvalidArgumentException('Kunci idempotensi job wajib 1–'.self::MAX_KEY_LENGTH.' karakter.');
        }

        return DB::transaction(function () use ($key, $effect): bool {
            // Eksekusi paralel dengan kunci sama menunggu di indeks unik sampai yang pertama selesai.
            $claimed = DB::table('job_executions')->insertOrIgnore([
                'idempotency_key' => $key,
                'executed_at' => now(),
            ]) === 1;

            if ($claimed) {
                $effect();
            }

            return $claimed;
        }, 3);
    }
}

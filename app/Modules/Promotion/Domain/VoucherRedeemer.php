<?php

namespace App\Modules\Promotion\Domain;

/**
 * Identitas pemakai voucher untuk menegakkan kuota per pengguna (BRULE-18).
 *
 * Akun memakai id; tamu memakai hash email agar email mentah tidak disimpan
 * di tabel promosi (AD-5). Nilai ini stabil antar sesi untuk pengguna yang
 * sama dan tidak dapat dibalik menjadi alamat email.
 */
final class VoucherRedeemer
{
    public static function key(?int $customerId, ?string $email): ?string
    {
        if ($customerId !== null) {
            return 'cust:'.$customerId;
        }

        $normalized = strtolower(trim((string) $email));

        return $normalized === '' ? null : 'mail:'.hash('sha256', $normalized);
    }
}

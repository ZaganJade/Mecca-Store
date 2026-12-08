<?php

namespace App\Modules\Promotion\Contracts;

/**
 * Indikasi promo untuk halaman cart (AC-3.8, FR-011).
 *
 * Hanya memberi tahu bahwa ada voucher relevan; validasi penuh tetap terjadi
 * di checkout (Story 13.2). Null berarti tidak ada voucher relevan.
 */
interface VoucherAvailability
{
    /**
     * @param  list<array{variant_id: int, line_total: int}>  $lines
     * @return array{label: string, description: string|null}|null
     */
    public function forCart(
        array $lines,
        int $subtotal,
        ?int $customerId,
        ?string $customerEmail,
    ): ?array;
}

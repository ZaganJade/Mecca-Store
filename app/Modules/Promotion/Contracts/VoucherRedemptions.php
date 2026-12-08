<?php

namespace App\Modules\Promotion\Contracts;

use Illuminate\Validation\ValidationException;

/**
 * Pencatatan redemption voucher saat order terbentuk (FR-011, BRULE-29).
 *
 * Dipanggil oleh Checkout di dalam transaksi pembentukan order. Implementasi
 * wajib mengunci baris voucher dan menghitung pemakaian terbaru sehingga
 * kuota tidak oversubscribed saat banyak checkout bersamaan.
 */
interface VoucherRedemptions
{
    /**
     * @param  list<string>  $codes  Kode voucher yang sudah divalidasi evaluator.
     * @param  int  $itemDiscountTotal  Total diskon item yang benar-benar dipakai.
     * @param  int  $shippingDiscount  Subsidi ongkir yang benar-benar dipakai.
     *
     * @throws ValidationException bila kuota habis atau voucher tidak lagi berlaku.
     */
    public function reserve(
        int $orderId,
        array $codes,
        int $itemDiscountTotal,
        int $shippingDiscount,
        ?int $customerId,
        ?string $customerEmail,
    ): void;
}

<?php

namespace App\Modules\Promotion\Infrastructure;

use App\Modules\Promotion\Contracts\VoucherRedemptions;
use App\Modules\Promotion\Domain\Voucher;
use App\Modules\Promotion\Domain\VoucherRedeemer;
use App\Modules\Promotion\Domain\VoucherRedemption;
use App\Modules\Promotion\Domain\VoucherType;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Pencatatan redemption voucher yang atomic (BRULE-29, AC-17).
 *
 * Dipanggil di dalam transaksi pembentukan order. Baris voucher dikunci
 * dengan `lockForUpdate` sebelum menghitung pemakaian, sehingga dua checkout
 * bersamaan tidak dapat melewati kuota total maupun kuota per pengguna.
 */
final class EloquentVoucherRedemptions implements VoucherRedemptions
{
    public function reserve(
        int $orderId,
        array $codes,
        int $itemDiscountTotal,
        int $shippingDiscount,
        ?int $customerId,
        ?string $customerEmail,
    ): void {
        $normalized = $this->normalize($codes);

        if ($normalized === []) {
            return;
        }

        // Urutan id tetap mencegah deadlock antar transaksi yang memakai
        // kombinasi voucher berbeda.
        /** @var Collection<string, Voucher> $vouchers */
        $vouchers = Voucher::query()
            ->whereIn('code', $normalized)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('code');

        foreach ($normalized as $code) {
            if (! $vouchers->has($code)) {
                throw $this->invalid("Kode voucher {$code} tidak ditemukan.");
            }
        }

        $voucherIds = $vouchers->pluck('id')->all();
        $redeemer = VoucherRedeemer::key($customerId, $customerEmail);

        // Locking read (bukan snapshot konsisten) agar hitungan melihat
        // redemption yang baru saja di-commit transaksi lain.
        $usedTotal = VoucherRedemption::query()
            ->whereIn('voucher_id', $voucherIds)
            ->lockForUpdate()
            ->get(['voucher_id'])
            ->countBy('voucher_id');

        $usedByRedeemer = $redeemer === null
            ? collect()
            : VoucherRedemption::query()
                ->whereIn('voucher_id', $voucherIds)
                ->where('redeemer_key', $redeemer)
                ->lockForUpdate()
                ->get(['voucher_id'])
                ->countBy('voucher_id');

        $now = CarbonImmutable::now();

        foreach ($normalized as $code) {
            /** @var Voucher $voucher */
            $voucher = $vouchers->get($code);

            if (! $voucher->isRunningAt($now)) {
                throw $this->invalid("Voucher {$voucher->code} sudah tidak berlaku.");
            }

            if ((int) ($usedTotal[$voucher->id] ?? 0) >= $voucher->total_quota) {
                throw $this->invalid("Kuota voucher {$voucher->code} sudah habis.");
            }

            if ($redeemer !== null && (int) ($usedByRedeemer[$voucher->id] ?? 0) >= $voucher->per_user_quota) {
                throw $this->invalid("Batas pemakaian voucher {$voucher->code} untuk akun ini sudah tercapai.");
            }
        }

        $amounts = $this->amounts($normalized, $vouchers, $itemDiscountTotal, $shippingDiscount);

        foreach ($normalized as $code) {
            /** @var Voucher $voucher */
            $voucher = $vouchers->get($code);

            VoucherRedemption::query()->create([
                'voucher_id' => $voucher->id,
                'order_id' => $orderId,
                'redeemer_key' => $redeemer ?? 'guest',
                'amount' => $amounts[$code] ?? 0,
            ]);
        }
    }

    /**
     * Hanya satu voucher per jenis pada konfigurasi default; bila kebijakan
     * mengizinkan lebih, total dibagi rata dengan sisa ke voucher pertama.
     *
     * @param  list<string>  $codes
     * @param  Collection<string, Voucher>  $vouchers
     * @return array<string, int>
     */
    private function amounts(array $codes, $vouchers, int $itemDiscountTotal, int $shippingDiscount): array
    {
        $itemCodes = [];
        $shippingCodes = [];

        foreach ($codes as $code) {
            /** @var Voucher $voucher */
            $voucher = $vouchers->get($code);
            $itemCodes = $voucher->type === VoucherType::Item ? [...$itemCodes, $code] : $itemCodes;
            $shippingCodes = $voucher->type === VoucherType::FreeShipping ? [...$shippingCodes, $code] : $shippingCodes;
        }

        $amounts = [];

        foreach ($this->split($itemDiscountTotal, $itemCodes) as $code => $amount) {
            $amounts[$code] = $amount;
        }

        foreach ($this->split($shippingDiscount, $shippingCodes) as $code => $amount) {
            $amounts[$code] = $amount;
        }

        return $amounts;
    }

    /**
     * @param  list<string>  $codes
     * @return array<string, int>
     */
    private function split(int $total, array $codes): array
    {
        if ($codes === []) {
            return [];
        }

        $count = count($codes);
        $base = intdiv($total, $count);
        $remainder = $total % $count;
        $result = [];

        foreach ($codes as $index => $code) {
            $result[$code] = $base + ($index === 0 ? $remainder : 0);
        }

        return $result;
    }

    /**
     * @param  array<int|string, mixed>  $codes
     * @return list<string>
     */
    private function normalize(array $codes): array
    {
        $normalized = [];

        foreach ($codes as $code) {
            $value = strtoupper(trim((string) $code));

            if ($value !== '' && ! in_array($value, $normalized, true)) {
                $normalized[] = $value;
            }
        }

        return $normalized;
    }

    private function invalid(string $message): ValidationException
    {
        return ValidationException::withMessages(['voucher_code' => $message]);
    }
}

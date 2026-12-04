<?php

namespace App\Modules\Inventory\Infrastructure;

use App\Modules\Administration\Contracts\Settings;
use App\Modules\Order\Domain\PaymentMethod;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Menentukan kapan reservasi stok kedaluwarsa (BRULE-04, T-O04).
 *
 * Nilai kebijakan dibaca dari Settings (PRD 12A), bukan literal:
 * - `checkout.online_payment_expiry_minutes` untuk pembayaran online,
 * - `checkout.cod_confirm_expiry_hours` untuk COD yang belum dikonfirmasi admin.
 */
final class ReservationExpiryPolicy
{
    public const ONLINE_PAYMENT_KEY = 'checkout.online_payment_expiry_minutes';

    public const COD_CONFIRM_KEY = 'checkout.cod_confirm_expiry_hours';

    public function __construct(private readonly Settings $settings) {}

    /**
     * Waktu kedaluwarsa untuk sebuah order berdasarkan metode pembayarannya.
     */
    public function expiresAt(PaymentMethod $method, ?CarbonInterface $from = null): CarbonImmutable
    {
        $base = $from !== null
            ? CarbonImmutable::instance($from)
            : CarbonImmutable::now();

        return $base->addMinutes($this->minutesFor($method));
    }

    /**
     * Durasi reservasi dalam menit untuk metode pembayaran tertentu.
     */
    public function minutesFor(PaymentMethod $method): int
    {
        return match ($method) {
            PaymentMethod::Cod => (int) $this->settings->get(self::COD_CONFIRM_KEY, 0) * 60,
            PaymentMethod::Online => (int) $this->settings->get(self::ONLINE_PAYMENT_KEY, 0),
        };
    }
}

<?php

namespace App\Modules\Inventory\Jobs;

use App\Modules\Inventory\Infrastructure\StockReservationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/**
 * Melepas reservasi yang melewati expires_at (T-O04, ARC-03).
 *
 * `expires_at` dihitung dari Settings (`checkout.online_payment_expiry_minutes` /
 * `checkout.cod_confirm_expiry_hours`) lewat ReservationExpiryPolicy saat reservasi
 * dibuat, jadi job ini cukup melepas yang sudah lewat. Idempoten: hanya reservasi
 * berstatus aktip yang diproses, dijalankan tiap menit dari scheduler.
 */
class ReleaseExpiredReservations implements ShouldQueue
{
    use Queueable;

    public function handle(StockReservationService $reservations): void
    {
        $released = $reservations->releaseExpired();

        if ($released > 0) {
            Log::info('Reservasi kedaluwarsa dilepas.', ['count' => $released]);
        }
    }
}

<?php

namespace App\Modules\Inventory\Jobs;

use App\Modules\Inventory\Infrastructure\StockReservationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Melepas reservasi yang melewati expires_at (T-O04). Penjadwalan memakai
 * Settings::get('checkout.*') setelah story 18.2 tersedia.
 */
class ReleaseExpiredReservations implements ShouldQueue
{
    use Queueable;

    public function handle(StockReservationService $reservations): void
    {
        $reservations->releaseExpired();
    }
}

<?php

namespace App\Modules\Analytics\Contracts;

use App\Modules\Analytics\Domain\KpiPeriod;
use App\Modules\Analytics\Domain\KpiSnapshot;

/**
 * Metrik dashboard (FR-040) sesuai metric dictionary PRD §12A.
 *
 * Implementasi sementara membaca langsung tabel order, profit snapshot, dan stok
 * (baca-saja, hanya di Analytics, AD-9). Read model dan uji metric dictionary
 * penuh dari Story 14.1 menggantikannya tanpa mengubah kontrak ini.
 */
interface KpiReadModel
{
    public function summary(KpiPeriod $period): KpiSnapshot;
}

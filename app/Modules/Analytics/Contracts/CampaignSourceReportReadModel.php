<?php

namespace App\Modules\Analytics\Contracts;

use App\Modules\Analytics\Domain\CampaignSourceReport;
use App\Modules\Analytics\Domain\KpiPeriod;

/**
 * Laporan sumber campaign (FR-040, AC-14.4) sesuai metric dictionary PRD §12A.
 *
 * Implementasi membaca read model metrik yang sama dengan dashboard agar angka
 * omzet, jumlah order, dan pengelompokan Direct/Unknown konsisten (ARC-P06).
 * Story 14.1 dapat mengganti implementasi read model tanpa mengubah kontrak ini.
 */
interface CampaignSourceReportReadModel
{
    public function report(KpiPeriod $period): CampaignSourceReport;
}

<?php

namespace App\Modules\Analytics\Domain;

/**
 * Hasil laporan sumber campaign untuk satu periode (AC-14.4).
 */
final readonly class CampaignSourceReport
{
    /**
     * @param  list<CampaignSourceReportRow>  $rows  diurutkan omzet terbesar
     */
    public function __construct(
        public int $orderCount,
        public int $revenue,
        public array $rows,
    ) {}
}

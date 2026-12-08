<?php

namespace App\Modules\Analytics\Domain;

/**
 * Satu baris laporan sumber campaign (FR-040, BRULE-24).
 *
 * `revenue` memakai omzet operasional tanpa ongkir, sama seperti dashboard.
 * Porsi dihitung server-side dalam basis poin (AD-10) agar tampilan hanya
 * memformat angka.
 */
final readonly class CampaignSourceReportRow
{
    /**
     * Kelompok untuk order tanpa parameter attribution (BRULE-24). Nilai ini
     * ditulis modul Promotion saat snapshot order; Analytics hanya menampilkan.
     */
    public const DIRECT_UNKNOWN = 'Direct/Unknown';

    public function __construct(
        public string $source,
        public int $orders,
        public int $revenue,
        public int $revenueShareBps,
    ) {}
}

<?php

namespace App\Modules\Analytics\Infrastructure;

use App\Modules\Analytics\Contracts\CampaignSourceReportReadModel;
use App\Modules\Analytics\Contracts\KpiReadModel;
use App\Modules\Analytics\Domain\CampaignSourceReport;
use App\Modules\Analytics\Domain\CampaignSourceReportRow;
use App\Modules\Analytics\Domain\KpiPeriod;
use Brick\Math\BigInteger;
use Brick\Math\RoundingMode;

/**
 * Laporan sumber campaign dari read model metrik (baca-saja, AD-9).
 *
 * Memakai `KpiReadModel::summary()` supaya omzet, jumlah order, dan kelompok
 * Direct/Unknown persis sama dengan dashboard. Porsi omzet dihitung di sini
 * (server-side) dalam basis poin; React hanya memformat (AD-10).
 */
final class LiveCampaignSourceReport implements CampaignSourceReportReadModel
{
    public function __construct(private readonly KpiReadModel $kpis) {}

    public function report(KpiPeriod $period): CampaignSourceReport
    {
        $snapshot = $this->kpis->summary($period);
        $rows = [];

        foreach ($snapshot->campaignSources as $source) {
            $rows[] = new CampaignSourceReportRow(
                source: $source['source'],
                orders: $source['orders'],
                revenue: $source['revenue'],
                revenueShareBps: self::shareBps($source['revenue'], $snapshot->revenue),
            );
        }

        // Omzet terbesar lebih dulu; sumber sebagai tie-breaker agar urutan stabil.
        usort($rows, fn (CampaignSourceReportRow $a, CampaignSourceReportRow $b): int => [$b->revenue, $a->source] <=> [$a->revenue, $b->source]);

        return new CampaignSourceReport(
            orderCount: $snapshot->orderCount,
            revenue: $snapshot->revenue,
            rows: $rows,
        );
    }

    /**
     * Porsi terhadap total omzet, dibulatkan ke basis poin terdekat.
     */
    private static function shareBps(int $part, int $total): int
    {
        if ($total <= 0) {
            return 0;
        }

        return BigInteger::of($part)
            ->multipliedBy(10_000)
            ->dividedBy($total, RoundingMode::HalfUp)
            ->toInt();
    }
}

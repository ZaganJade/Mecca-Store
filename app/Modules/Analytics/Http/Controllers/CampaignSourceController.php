<?php

namespace App\Modules\Analytics\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Analytics\Contracts\CampaignSourceReportReadModel;
use App\Modules\Analytics\Domain\CampaignSourceReportRow;
use App\Modules\Analytics\Domain\KpiPeriod;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Laporan sumber campaign dengan filter periode (FR-040, AC-14.4, BRULE-24).
 *
 * Order tanpa parameter attribution tampil sebagai kelompok Direct/Unknown.
 */
class CampaignSourceController extends Controller
{
    public function __invoke(Request $request, CampaignSourceReportReadModel $report): Response
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d', 'required_with:to'],
            'to' => ['nullable', 'date_format:Y-m-d', 'required_with:from', 'after_or_equal:from'],
        ]);

        $period = isset($filters['from'], $filters['to'])
            ? KpiPeriod::fromDates($filters['from'], $filters['to'])
            : KpiPeriod::lastDays(7);

        $result = $report->report($period);

        return Inertia::render('admin/analytics/campaign-sources', [
            'period' => ['from' => $period->from->format('Y-m-d'), 'to' => $period->to->format('Y-m-d')],
            'totals' => ['orders' => $result->orderCount, 'revenue' => $result->revenue],
            'sources' => array_map(fn (CampaignSourceReportRow $row): array => [
                'source' => $row->source,
                'orders' => $row->orders,
                'revenue' => $row->revenue,
                'revenue_share_bps' => $row->revenueShareBps,
                'direct_unknown' => $row->source === CampaignSourceReportRow::DIRECT_UNKNOWN,
            ], $result->rows),
        ]);
    }
}

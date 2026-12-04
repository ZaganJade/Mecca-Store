<?php

namespace App\Modules\Analytics\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Analytics\Contracts\KpiReadModel;
use App\Modules\Analytics\Domain\KpiPeriod;
use App\Modules\Identity\Infrastructure\IdentityGates;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Dashboard KPI operasional dengan filter periode dan drill down (FR-040, UC-022).
 * HPP dan profit hanya untuk owner (FSD 2.4).
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request, KpiReadModel $kpis): Response
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d', 'required_with:to'],
            'to' => ['nullable', 'date_format:Y-m-d', 'required_with:from', 'after_or_equal:from'],
        ]);

        $period = isset($filters['from'], $filters['to'])
            ? KpiPeriod::fromDates($filters['from'], $filters['to'])
            : KpiPeriod::lastDays(7);

        $current = $kpis->summary($period);
        $previous = $kpis->summary($period->previous());
        $isOwner = Gate::forUser($request->user())->allows(IdentityGates::OWNER_ONLY);
        $from = $period->from->format('Y-m-d');
        $to = $period->to->format('Y-m-d');

        $change = fn (int $now, int $before): ?int => $before === 0 ? null : intdiv(($now - $before) * 10_000, $before);

        return Inertia::render('admin/analytics/dashboard', [
            'period' => ['from' => $from, 'to' => $to],
            'kpis' => array_values(array_filter([
                [
                    'key' => 'revenue', 'label' => 'Omzet operasional', 'value' => $current->revenue, 'format' => 'rupiah',
                    'change_bps' => $change($current->revenue, $previous->revenue),
                    'hint' => 'Tanpa ongkir; ongkir dibayar pelanggan '.number_format($current->shippingRevenue, 0, ',', '.'),
                    'drill_url' => route('admin.orders.index', ['from' => $from, 'to' => $to]),
                ],
                [
                    'key' => 'orders', 'label' => 'Order diakui', 'value' => $current->orderCount, 'format' => 'number',
                    'change_bps' => $change($current->orderCount, $previous->orderCount),
                    'hint' => null,
                    'drill_url' => route('admin.orders.index', ['from' => $from, 'to' => $to]),
                ],
                [
                    'key' => 'aov', 'label' => 'AOV', 'value' => $current->averageOrderValue, 'format' => 'rupiah',
                    'change_bps' => $change($current->averageOrderValue, $previous->averageOrderValue),
                    'hint' => 'Rata-rata per order, tanpa ongkir',
                    'drill_url' => null,
                ],
                $isOwner ? [
                    'key' => 'hpp', 'label' => 'HPP / COGS', 'value' => $current->hppTotal, 'format' => 'rupiah',
                    'change_bps' => $change($current->hppTotal, $previous->hppTotal),
                    'hint' => $current->profitComplete ? null : 'Estimate',
                    'drill_url' => route('admin.hpp.index'),
                ] : null,
                $isOwner ? [
                    'key' => 'profit', 'label' => 'Contribution profit', 'value' => $current->contributionProfit, 'format' => 'rupiah',
                    'change_bps' => $change($current->contributionProfit, $previous->contributionProfit),
                    'hint' => $current->profitComplete ? null : 'Estimate, sebagian biaya belum lengkap',
                    'drill_url' => route('admin.orders.index', ['from' => $from, 'to' => $to]),
                ] : null,
            ])),
            'stock' => [
                'low' => $current->lowStockSkus,
                'out' => $current->outOfStockSkus,
            ],
            'returns' => $current->returns,
            'top_products' => $current->topProducts,
            'campaign_sources' => $current->campaignSources,
        ]);
    }
}

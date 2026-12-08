<?php

namespace App\Modules\Analytics\Infrastructure;

use App\Modules\Administration\Contracts\Settings;
use App\Modules\Analytics\Contracts\KpiReadModel;
use App\Modules\Analytics\Domain\KpiPeriod;
use App\Modules\Analytics\Domain\KpiSnapshot;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Order diakui sementara: order online yang sudah melewati pending_payment (T-O03
 * hanya terjadi setelah paid) dan belum batal/kedaluwarsa. COD baru diakui setelah
 * settlement tersedia dari modul Payment (Story 6.4), sehingga belum dihitung di sini.
 */
final class LiveKpiQuery implements KpiReadModel
{
    /** @var list<string> */
    private const RECOGNIZED = [
        'confirmed', 'on_hold', 'processing', 'packed', 'shipped', 'delivered', 'completed',
        'delivery_failed', 'returning_to_sender', 'returned_to_sender',
    ];

    public function __construct(private readonly Settings $settings) {}

    public function summary(KpiPeriod $period): KpiSnapshot
    {
        $orders = $this->recognizedOrders($period);

        $totals = (clone $orders)
            ->leftJoin('order_profit_snapshots as ps', 'ps.order_id', '=', 'orders.id')
            ->selectRaw('COUNT(orders.id) as order_count')
            ->selectRaw('COALESCE(SUM(orders.subtotal - orders.discount_total), 0) as revenue')
            ->selectRaw('COALESCE(SUM(orders.shipping_fee), 0) as shipping_revenue')
            ->selectRaw('COALESCE(SUM(ps.hpp_total - ps.reversed_hpp), 0) as hpp_total')
            ->selectRaw('COALESCE(SUM(ps.contribution_profit), 0) as profit')
            ->selectRaw('SUM(CASE WHEN ps.id IS NULL OR ps.is_complete = 0 THEN 1 ELSE 0 END) as incomplete')
            ->first();

        $orderCount = (int) ($totals->order_count ?? 0);
        $revenue = (int) ($totals->revenue ?? 0);

        $threshold = (int) $this->settings->get('inventory.low_stock_threshold', 3);
        $stock = DB::table('stock_balances')
            ->selectRaw('SUM(CASE WHEN on_hand - reserved <= 0 THEN 1 ELSE 0 END) as out_of_stock')
            ->selectRaw('SUM(CASE WHEN on_hand - reserved > 0 AND on_hand - reserved <= ? THEN 1 ELSE 0 END) as low_stock', [$threshold])
            ->first();

        $rows = (clone $orders)
            ->join('order_items', 'order_items.order_id', '=', 'orders.id')
            ->groupBy('order_items.sku', 'order_items.product_name')
            ->selectRaw('order_items.sku as sku, order_items.product_name as product_name')
            ->selectRaw('SUM(order_items.quantity) as quantity, SUM(order_items.line_total) as revenue')
            ->orderByDesc('quantity')
            ->limit(5)
            ->get();

        $top = [];

        foreach ($rows as $row) {
            $top[] = [
                'sku' => (string) $row->sku,
                'product_name' => (string) $row->product_name,
                'quantity' => (int) $row->quantity,
                'revenue' => (int) $row->revenue,
            ];
        }

        return new KpiSnapshot(
            revenue: $revenue,
            shippingRevenue: (int) ($totals->shipping_revenue ?? 0),
            orderCount: $orderCount,
            averageOrderValue: $orderCount > 0 ? intdiv($revenue + intdiv($orderCount, 2), $orderCount) : 0,
            hppTotal: (int) ($totals->hpp_total ?? 0),
            contributionProfit: (int) ($totals->profit ?? 0),
            profitComplete: $orderCount > 0 && (int) ($totals->incomplete ?? 0) === 0,
            lowStockSkus: (int) ($stock->low_stock ?? 0),
            outOfStockSkus: (int) ($stock->out_of_stock ?? 0),
            returns: null,
            topProducts: $top,
            campaignSources: $this->campaignSources($orders),
        );
    }

    /** @return list<array{source: string, orders: int, revenue: int}> */
    private function campaignSources(Builder $orders): array
    {
        $result = [];
        foreach ((clone $orders)->groupBy('orders.source')
            ->selectRaw('orders.source as source, COUNT(*) as orders, SUM(orders.subtotal - orders.discount_total) as revenue')
            ->orderBy('orders.source')->get() as $row) {
            $result[] = ['source' => (string) $row->source, 'orders' => (int) $row->orders, 'revenue' => (int) $row->revenue];
        }

        return $result;
    }

    private function recognizedOrders(KpiPeriod $period): Builder
    {
        return DB::table('orders')
            ->where('orders.payment_method', 'online')
            ->where('orders.kind', 'sale')
            ->whereIn('orders.status', self::RECOGNIZED)
            ->whereBetween('orders.placed_at', [$period->from->utc(), $period->to->utc()]);
    }
}

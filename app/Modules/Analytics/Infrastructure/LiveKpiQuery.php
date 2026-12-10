<?php

namespace App\Modules\Analytics\Infrastructure;

use App\Modules\Administration\Contracts\Settings;
use App\Modules\Analytics\Contracts\KpiReadModel;
use App\Modules\Analytics\Domain\KpiPeriod;
use App\Modules\Analytics\Domain\KpiSnapshot;
use Brick\Math\BigInteger;
use Brick\Math\RoundingMode;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Read model metrik operasional baca-saja (AD-9) sesuai Metric Dictionary PRD §12A.
 *
 * - Order diakui: online berstatus payment paid (pada paid_at, dengan fallback status
 *   terkonfirmasi bila belum memiliki baris payment) atau COD dengan settlement settled
 *   (pada settled_at), seluruhnya difilter dalam batas hari Asia/Jakarta.
 * - Refund succeeded dikurangkan pada periode succeeded_at tanpa mengubah periode lalu.
 * - HPP dibalik hanya untuk item retur yang lolos inspeksi layak / direstock.
 * - Shipping charged dipisahkan dari omzet; biaya ongkir toko = max(0, actual - charged).
 */
final class LiveKpiQuery implements KpiReadModel
{
    /** @var list<string> */
    private const RECOGNIZED_ONLINE_FALLBACK = [
        'confirmed', 'on_hold', 'processing', 'packed', 'shipped', 'delivered', 'completed',
        'delivery_failed', 'returning_to_sender', 'returned_to_sender',
    ];

    /** @var list<string> */
    private const PAID_PAYMENT_STATUSES = [
        'paid', 'partially_refunded', 'refunded',
    ];

    public function __construct(private readonly Settings $settings) {}

    public function summary(KpiPeriod $period): KpiSnapshot
    {
        [$fromDb, $toDb] = $this->dbBounds($period);
        $orders = $this->recognizedOrders($fromDb, $toDb);

        $orderRows = (clone $orders)
            ->leftJoin('order_profit_snapshots as ps', 'ps.order_id', '=', 'orders.id')
            ->select([
                'orders.id',
                'orders.source',
                'orders.subtotal',
                'orders.discount_total',
                'orders.shipping_fee',
                'ps.id as snapshot_id',
                'ps.item_revenue',
                'ps.hpp_total',
                'ps.hpp_complete',
                'ps.payment_fee',
                'ps.shipping_charged',
                'ps.shipping_actual',
                'ps.other_costs',
                'ps.refunded_item_amount as snapshot_refunded_item_amount',
                'ps.reversed_hpp as snapshot_reversed_hpp',
                'ps.is_complete as snapshot_is_complete',
            ])
            ->get();

        $orderCount = $orderRows->count();
        $recognizedOrderIds = [];
        $revenue = 0;
        $shippingRevenue = 0;
        $grossHpp = 0;
        $paymentFeeTotal = 0;
        $storeShippingCost = 0;
        $otherCostsTotal = 0;
        $incompleteOrders = 0;
        $hppIncompleteCount = 0;
        $sourceBuckets = [];

        foreach ($orderRows as $row) {
            $orderId = (int) $row->id;
            $recognizedOrderIds[] = $orderId;

            $itemRevenue = $row->item_revenue !== null
                ? (int) $row->item_revenue
                : max(0, (int) $row->subtotal - (int) $row->discount_total);
            $shippingCharged = $row->shipping_charged !== null
                ? (int) $row->shipping_charged
                : (int) $row->shipping_fee;
            $shippingActual = $row->shipping_actual !== null ? (int) $row->shipping_actual : null;
            $paymentFee = $row->payment_fee !== null ? (int) $row->payment_fee : null;
            $orderHpp = $row->hpp_total !== null ? (int) $row->hpp_total : 0;
            $otherCosts = $row->other_costs !== null ? (int) $row->other_costs : 0;

            $revenue += $itemRevenue;
            $shippingRevenue += $shippingCharged;
            $grossHpp += $orderHpp;
            $paymentFeeTotal += $paymentFee ?? 0;
            $storeShippingCost += max(0, ($shippingActual ?? $shippingCharged) - $shippingCharged);
            $otherCostsTotal += $otherCosts;

            $hasSnapshot = $row->snapshot_id !== null;
            $hppComplete = $hasSnapshot && (bool) $row->hpp_complete;
            $orderComplete = $hppComplete
                && $paymentFee !== null
                && $shippingActual !== null
                && (bool) $row->snapshot_is_complete;

            if (! $hppComplete) {
                $hppIncompleteCount++;
            }

            if (! $orderComplete) {
                $incompleteOrders++;
            }

            $source = trim((string) ($row->source ?? ''));
            if ($source === '') {
                $source = 'Direct/Unknown';
            }

            if (! isset($sourceBuckets[$source])) {
                $sourceBuckets[$source] = ['source' => $source, 'orders' => 0, 'revenue' => 0];
            }

            $sourceBuckets[$source]['orders']++;
            $sourceBuckets[$source]['revenue'] += $itemRevenue;
        }

        ksort($sourceBuckets);
        $campaignSources = array_values($sourceBuckets);

        // Refund succeeded pada periode ini (periode lalu tidak diubah).
        $refundImpact = $this->periodRefundImpact($fromDb, $toDb, $recognizedOrderIds, $orderRows);
        $refundItemAmount = $refundImpact['refund_item_amount'];
        $reversedHpp = $refundImpact['reversed_hpp'];

        $netRevenue = $revenue - $refundItemAmount;
        $hppTotal = $grossHpp - $reversedHpp;
        $contributionProfit = $netRevenue - $hppTotal - $paymentFeeTotal - $storeShippingCost - $otherCostsTotal;
        $averageOrderValue = $orderCount > 0
            ? BigInteger::of($revenue)->dividedBy($orderCount, RoundingMode::HalfUp)->toInt()
            : 0;

        $threshold = (int) $this->settings->get('inventory.low_stock_threshold', 3);
        $stock = DB::table('stock_balances')
            ->selectRaw('SUM(CASE WHEN on_hand - reserved <= 0 THEN 1 ELSE 0 END) as out_of_stock')
            ->selectRaw('SUM(CASE WHEN on_hand - reserved > 0 AND on_hand - reserved <= ? THEN 1 ELSE 0 END) as low_stock', [$threshold])
            ->first();

        $returnsCount = (int) DB::table('returns')
            ->whereBetween('created_at', [$fromDb, $toDb])
            ->count();

        $topProducts = $this->topProducts($recognizedOrderIds);

        return new KpiSnapshot(
            revenue: $revenue,
            shippingRevenue: $shippingRevenue,
            orderCount: $orderCount,
            averageOrderValue: $averageOrderValue,
            hppTotal: $hppTotal,
            contributionProfit: $contributionProfit,
            profitComplete: $orderCount > 0 && $incompleteOrders === 0,
            lowStockSkus: (int) ($stock->low_stock ?? 0),
            outOfStockSkus: (int) ($stock->out_of_stock ?? 0),
            returns: $returnsCount,
            topProducts: $topProducts,
            campaignSources: $campaignSources,
            refundItemAmount: $refundItemAmount,
            netRevenue: $netRevenue,
            storeShippingCost: $storeShippingCost,
            paymentFeeTotal: $paymentFeeTotal,
            otherCostsTotal: $otherCostsTotal,
            hppIncompleteCount: $hppIncompleteCount,
        );
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function dbBounds(KpiPeriod $period): array
    {
        $tz = (string) config('app.timezone', 'UTC');

        return [
            $period->from->setTimezone($tz)->format('Y-m-d H:i:s'),
            $period->to->setTimezone($tz)->format('Y-m-d H:i:s'),
        ];
    }

    private function recognizedOrders(string $fromDb, string $toDb): Builder
    {
        $paymentAgg = DB::table('payments')
            ->select('order_id')
            ->selectRaw("MAX(CASE WHEN status IN ('paid', 'partially_refunded', 'refunded') THEN 1 ELSE 0 END) as has_paid_payment")
            ->selectRaw("MIN(CASE WHEN status IN ('paid', 'partially_refunded', 'refunded') THEN paid_at END) as first_paid_at")
            ->groupBy('order_id');

        return DB::table('orders')
            ->leftJoinSub($paymentAgg, 'pay_agg', 'pay_agg.order_id', '=', 'orders.id')
            ->leftJoin('cod_settlements as cod_s', 'cod_s.order_id', '=', 'orders.id')
            // Order pengganti (Story 12.5) bukan penjualan baru; tidak diakui sebagai omzet.
            ->where('orders.kind', 'sale')
            ->where(function (Builder $query) use ($fromDb, $toDb): void {
                // 1. Order online yang memiliki baris payment berstatus paid (atau sudah sebagian/penuh refund).
                $query->where(function (Builder $onlinePaid) use ($fromDb, $toDb): void {
                    $onlinePaid->where('orders.payment_method', 'online')
                        ->where('pay_agg.has_paid_payment', 1)
                        ->whereRaw('COALESCE(pay_agg.first_paid_at, orders.placed_at) BETWEEN ? AND ?', [$fromDb, $toDb]);
                })
                // 2. Fallback order online terkonfirmasi tanpa baris payment (fixture test 14.2/14.3).
                    ->orWhere(function (Builder $onlineFallback) use ($fromDb, $toDb): void {
                        $onlineFallback->where('orders.payment_method', 'online')
                            ->whereNull('pay_agg.order_id')
                            ->whereIn('orders.status', self::RECOGNIZED_ONLINE_FALLBACK)
                            ->whereBetween('orders.placed_at', [$fromDb, $toDb]);
                    })
                // 3. Order COD yang sudah settled pada tanggal settled_at.
                    ->orWhere(function (Builder $codSettled) use ($fromDb, $toDb): void {
                        $codSettled->where('orders.payment_method', 'cod')
                            ->where('cod_s.status', 'settled')
                            ->whereNotNull('cod_s.settled_at')
                            ->whereBetween('cod_s.settled_at', [$fromDb, $toDb]);
                    });
            });
    }

    /**
     * Hitung pengurangan omzet bersih dan pembalikan HPP dari refund succeeded pada periode aktif.
     *
     * @param  list<int>  $recognizedOrderIds
     * @param  Collection<int, \stdClass>  $orderRows
     * @return array{refund_item_amount: int, reversed_hpp: int}
     */
    private function periodRefundImpact(
        string $fromDb,
        string $toDb,
        array $recognizedOrderIds,
        Collection $orderRows,
    ): array {
        $refundItemAmount = 0;
        $reversedHpp = 0;

        $refundRows = DB::table('refunds as r')
            ->join('payments as p', 'p.id', '=', 'r.payment_id')
            ->join('orders as o', 'o.id', '=', 'p.order_id')
            ->leftJoin('order_profit_snapshots as ps', 'ps.order_id', '=', 'o.id')
            ->where('r.status', 'succeeded')
            ->whereIn('p.status', self::PAID_PAYMENT_STATUSES)
            ->whereNotNull('r.succeeded_at')
            ->whereBetween('r.succeeded_at', [$fromDb, $toDb])
            ->select([
                'r.id',
                'r.amount',
                'r.return_id',
                'r.return_number',
                'o.id as order_id',
                'o.subtotal',
                'o.discount_total',
                'ps.item_revenue',
                'ps.reversed_hpp as snapshot_reversed_hpp',
            ])
            ->get();

        $countedSnapshotReversalOrders = [];

        foreach ($refundRows as $refund) {
            $orderId = (int) $refund->order_id;
            $orderItemRevenue = $refund->item_revenue !== null
                ? (int) $refund->item_revenue
                : max(0, (int) $refund->subtotal - (int) $refund->discount_total);

            $returnRecord = $this->resolveReturnRecord(
                $refund->return_id !== null ? (int) $refund->return_id : null,
                $refund->return_number !== null ? (string) $refund->return_number : null,
            );

            if ($returnRecord !== null) {
                $eligibleItemTotal = (int) DB::table('return_items')
                    ->where('return_id', $returnRecord->id)
                    ->sum('eligible_item_amount');

                $itemPortion = $eligibleItemTotal > 0
                    ? min((int) $refund->amount, $eligibleItemTotal)
                    : min((int) $refund->amount, $orderItemRevenue);

                $refundItemAmount += $itemPortion;
                $reversedHpp += $this->restockedHppForReturn($orderId, $returnRecord);
            } else {
                $refundItemAmount += min((int) $refund->amount, $orderItemRevenue);

                if (
                    ! isset($countedSnapshotReversalOrders[$orderId])
                    && (int) ($refund->snapshot_reversed_hpp ?? 0) > 0
                ) {
                    $reversedHpp += (int) $refund->snapshot_reversed_hpp;
                    $countedSnapshotReversalOrders[$orderId] = true;
                }
            }
        }

        // Fallback kompatibilitas jika caller mencatat refund langsung lewat ProfitSnapshots::applyRefund()
        // tanpa baris di tabel refunds.
        if ($recognizedOrderIds !== []) {
            $ordersWithRefundRecords = DB::table('refunds as r')
                ->join('payments as p', 'p.id', '=', 'r.payment_id')
                ->whereIn('p.order_id', $recognizedOrderIds)
                ->where('r.status', 'succeeded')
                ->distinct()
                ->pluck('p.order_id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();

            $recordedLookup = array_flip($ordersWithRefundRecords);

            foreach ($orderRows as $row) {
                $orderId = (int) $row->id;
                if (isset($recordedLookup[$orderId])) {
                    continue;
                }

                $snapshotRefund = (int) ($row->snapshot_refunded_item_amount ?? 0);
                $snapshotReversed = (int) ($row->snapshot_reversed_hpp ?? 0);

                if ($snapshotRefund > 0 || $snapshotReversed > 0) {
                    $refundItemAmount += $snapshotRefund;
                    $reversedHpp += $snapshotReversed;
                }
            }
        }

        return [
            'refund_item_amount' => $refundItemAmount,
            'reversed_hpp' => $reversedHpp,
        ];
    }

    private function resolveReturnRecord(?int $returnId, ?string $returnNumber): ?\stdClass
    {
        if ($returnId !== null) {
            return DB::table('returns')
                ->where('id', $returnId)
                ->first(['id', 'return_number', 'inspection_result', 'restock_decision']);
        }

        if ($returnNumber !== null && trim($returnNumber) !== '') {
            return DB::table('returns')
                ->where('return_number', trim($returnNumber))
                ->first(['id', 'return_number', 'inspection_result', 'restock_decision']);
        }

        return null;
    }

    private function restockedHppForReturn(int $orderId, \stdClass $returnRecord): int
    {
        $returnId = (int) $returnRecord->id;
        $returnNumber = (string) $returnRecord->return_number;

        $inspections = DB::table('return_inspections')
            ->where(function (Builder $q) use ($returnId, $returnNumber): void {
                $q->where('return_id', $returnId)
                    ->orWhere('return_number', $returnNumber);
            })
            ->get(['product_variant_id', 'quantity', 'result']);

        if ($inspections->isNotEmpty()) {
            $unitHppByVariant = DB::table('order_items')
                ->where('order_id', $orderId)
                ->whereNotNull('product_variant_id')
                ->pluck('unit_hpp', 'product_variant_id');

            $reversed = 0;

            foreach ($inspections as $inspection) {
                // Nilai InspectionResult::Layak milik modul Return (AD-9: Analytics hanya membaca tabel).
                if ((string) $inspection->result !== 'resellable') {
                    continue;
                }

                $variantId = (int) $inspection->product_variant_id;
                $unitHpp = (int) ($unitHppByVariant[$variantId] ?? 0);
                $reversed += (int) $inspection->quantity * $unitHpp;
            }

            return $reversed;
        }

        // Nilai yang ditulis InspectReturnedItem: restock_decision restocked, inspection_result resellable.
        $restockedByFlag = (string) ($returnRecord->restock_decision ?? '') === 'restocked'
            || (string) ($returnRecord->inspection_result ?? '') === 'resellable';

        if (! $restockedByFlag) {
            return 0;
        }

        return (int) DB::table('return_items as ri')
            ->join('order_items as oi', 'oi.id', '=', 'ri.order_item_id')
            ->where('ri.return_id', $returnId)
            ->selectRaw('COALESCE(SUM(ri.quantity * COALESCE(oi.unit_hpp, 0)), 0) as total')
            ->value('total');
    }

    /**
     * @param  list<int>  $recognizedOrderIds
     * @return list<array{sku: string, product_name: string, quantity: int, revenue: int}>
     */
    private function topProducts(array $recognizedOrderIds): array
    {
        if ($recognizedOrderIds === []) {
            return [];
        }

        $rows = DB::table('order_items')
            ->whereIn('order_id', $recognizedOrderIds)
            ->groupBy('sku', 'product_name')
            ->selectRaw('sku, product_name, SUM(quantity) as quantity, SUM(line_total) as revenue')
            ->orderByDesc('quantity')
            ->orderByDesc('revenue')
            ->orderBy('sku')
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

        return $top;
    }
}

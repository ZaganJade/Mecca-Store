<?php

use App\Models\User;
use App\Modules\Administration\Contracts\Settings;
use App\Modules\Analytics\Contracts\KpiReadModel;
use App\Modules\Analytics\Domain\KpiPeriod;
use App\Modules\Analytics\Domain\ReportExport;
use App\Modules\Catalog\Domain\ProductVariant;
use App\Modules\Inventory\Domain\StockBalance;
use App\Modules\Order\Actions\OpenOrder;
use App\Modules\Order\Contracts\OrderTransitions;
use App\Modules\Order\Domain\Actor;
use App\Modules\Order\Domain\Order;
use App\Modules\Order\Domain\OrderStatus;
use App\Modules\Order\Domain\OrderTransition;
use App\Modules\Order\Domain\PaymentMethod;
use App\Modules\Payment\Domain\CodSettlement;
use App\Modules\Payment\Domain\CodSettlementStatus;
use App\Modules\Payment\Domain\Payment;
use App\Modules\Payment\Domain\PaymentStatus;
use App\Modules\Pricing\Contracts\ProfitSnapshots;
use App\Modules\Pricing\Domain\OrderProfitSnapshot;
use App\Modules\Return\Domain\InspectionResult;
use Carbon\CarbonImmutable;
use Database\Seeders\SettingsSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

// Story 14.1 — Read Model Metrik dan Uji Metric Dictionary (AC-14.3, AC-14.8, PRD §12A)

beforeEach(function () {
    $this->seed(SettingsSeeder::class);
});

function toDbTimestamp(CarbonImmutable $time): string
{
    return $time->setTimezone((string) config('app.timezone', 'UTC'))->format('Y-m-d H:i:s');
}

/**
 * Buat order contoh PRD §12A: 2 item @Rp150.000, voucher Rp30.000,
 * shipping charged Rp15.000, actual shipping Rp18.000, payment fee Rp4.000, HPP Rp80.000/item.
 *
 * @return array{order: Order, payment: Payment, variant: ProductVariant, order_item_id: int}
 */
function createPrdPaidExample(
    CarbonImmutable $paidAtWib,
    bool $completeHpp = true,
    ?int $paymentFee = 4_000,
    ?int $actualShipping = 18_000,
): array {
    $variant = ProductVariant::factory()->create();

    $order = app(OpenOrder::class)->handle([
        'customer_name' => 'Pelanggan PRD',
        'customer_email' => 'prd-'.Str::lower(Str::random(6)).'@example.test',
        'payment_method' => PaymentMethod::Online,
        'subtotal' => 300_000,
        'discount_total' => 30_000,
        'shipping_fee' => 15_000,
        'total' => 285_000,
    ], [
        [
            'sku' => 'PRD-12A-01',
            'product_name' => 'Gamis Mecca Premium',
            'quantity' => 2,
            'unit_price' => 150_000,
            'discount_amount' => 30_000,
            'line_total' => 270_000,
            'unit_hpp' => $completeHpp ? 80_000 : null,
        ],
    ]);

    $order->forceFill(['placed_at' => $paidAtWib->utc()])->save();

    $orderItemId = (int) DB::table('order_items')
        ->where('order_id', $order->id)
        ->value('id');

    DB::table('order_items')
        ->where('id', $orderItemId)
        ->update(['product_variant_id' => $variant->id]);

    app(OrderTransitions::class)->apply($order->id, OrderTransition::ConfirmPaid, Actor::system());

    $payment = Payment::query()->create([
        'order_id' => $order->id,
        'provider' => 'mock',
        'method' => 'va',
        'status' => PaymentStatus::Paid,
        'amount' => 285_000,
        'refunded_amount' => 0,
        'idempotency_key' => 'PAY-'.Str::upper(Str::random(10)),
        'provider_ref' => 'MOCK-'.Str::upper(Str::random(10)),
        'paid_at' => toDbTimestamp($paidAtWib),
    ]);

    if ($paymentFee !== null) {
        app(ProfitSnapshots::class)->recordPaymentFee($order->id, $paymentFee);
    }

    if ($actualShipping !== null) {
        app(ProfitSnapshots::class)->recordActualShipping($order->id, $actualShipping);
    }

    $snapshot = OrderProfitSnapshot::query()->where('order_id', $order->id)->firstOrFail();
    $snapshot->hpp_complete = $completeHpp;
    $snapshot->recalculate();
    $snapshot->save();

    return [
        'order' => $order->fresh(),
        'payment' => $payment->fresh(),
        'variant' => $variant,
        'order_item_id' => $orderItemId,
    ];
}

/**
 * Catat retur + inspeksi + refund succeeded untuk contoh refund parsial PRD §12A.
 */
function recordPartialReturnRefund(
    Order $order,
    Payment $payment,
    ProductVariant $variant,
    int $orderItemId,
    CarbonImmutable $refundSucceededAtWib,
    bool $restocked = true,
    int $refundAmount = 135_000,
): void {
    $customer = User::factory()->create();
    $returnNumber = 'RET-'.Str::upper(Str::random(8));
    $dbTime = toDbTimestamp($refundSucceededAtWib);

    $returnId = DB::table('returns')->insertGetId([
        'return_number' => $returnNumber,
        'order_id' => $order->id,
        'customer_id' => $customer->id,
        'status' => 'completed',
        'reason_code' => 'customer_size',
        'reason' => 'Ukuran tidak sesuai',
        'requested_resolution' => 'refund',
        'resolution' => 'refund',
        'requires_physical_return' => true,
        'inspection_result' => ($restocked ? InspectionResult::Layak : InspectionResult::TidakLayak)->value,
        'restock_decision' => $restocked ? 'restocked' : 'not_restocked',
        'delivered_at' => $dbTime,
        'window_expires_at' => toDbTimestamp($refundSucceededAtWib->addDays(7)),
        'created_at' => $dbTime,
        'updated_at' => $dbTime,
    ]);

    DB::table('return_items')->insert([
        'return_id' => $returnId,
        'order_item_id' => $orderItemId,
        'product_variant_id' => $variant->id,
        'sku' => 'PRD-12A-01',
        'product_name' => 'Gamis Mecca Premium',
        'quantity' => 1,
        'eligible_item_amount' => 135_000,
    ]);

    DB::table('return_inspections')->insert([
        'return_id' => $returnId,
        'return_number' => $returnNumber,
        'product_variant_id' => $variant->id,
        'quantity' => 1,
        'result' => ($restocked ? InspectionResult::Layak : InspectionResult::TidakLayak)->value,
        'notes' => $restocked ? 'Barang layak dijual kembali' : 'Barang rusak tidak direstock',
        'created_at' => $dbTime,
        'updated_at' => $dbTime,
    ]);

    $payment->forceFill([
        'status' => PaymentStatus::PartiallyRefunded,
        'refunded_amount' => $payment->refunded_amount + $refundAmount,
    ])->save();

    DB::table('refunds')->insert([
        'refund_number' => 'RFD-'.Str::upper(Str::random(8)),
        'payment_id' => $payment->id,
        'return_id' => $returnId,
        'return_number' => $returnNumber,
        'idempotency_key' => $returnNumber,
        'channel' => 'gateway',
        'provider' => 'mock',
        'provider_refund_ref' => 'EXT-RFD-'.Str::upper(Str::random(8)),
        'status' => 'succeeded',
        'amount' => $refundAmount,
        'reason' => 'Refund parsial 1 item alasan pelanggan',
        'attempt_count' => 1,
        'succeeded_at' => $dbTime,
        'created_at' => $dbTime,
        'updated_at' => $dbTime,
    ]);

    app(ProfitSnapshots::class)->applyRefund($order->id, 135_000, $restocked ? 80_000 : 0);
}

it('AC-14.8 matches PRD §12A Example 1 (Paid) with separated shipping and complete profit', function () {
    $date = CarbonImmutable::parse('2026-12-05 10:00:00', 'Asia/Jakarta');
    createPrdPaidExample($date);

    $snapshot = app(KpiReadModel::class)->summary(KpiPeriod::fromDates('2026-12-05', '2026-12-05'));

    expect($snapshot->revenue)->toBe(270_000)
        ->and($snapshot->netRevenue())->toBe(270_000)
        ->and($snapshot->shippingRevenue)->toBe(15_000)
        ->and($snapshot->orderCount)->toBe(1)
        ->and($snapshot->averageOrderValue)->toBe(270_000)
        ->and($snapshot->hppTotal)->toBe(160_000)
        ->and($snapshot->storeShippingCost)->toBe(3_000)
        ->and($snapshot->paymentFeeTotal)->toBe(4_000)
        ->and($snapshot->contributionProfit)->toBe(103_000)
        ->and($snapshot->profitComplete)->toBeTrue()
        ->and($snapshot->hppIncompleteCount)->toBe(0);
});

it('AC-14.8 matches PRD §12A Example 2 (Partial Refund with restock vs non-restock)', function () {
    $date = CarbonImmutable::parse('2026-12-06 11:00:00', 'Asia/Jakarta');
    $paid = createPrdPaidExample($date);

    // 1 item diretur alasan pelanggan, direstock, refund Rp135.000 (diskon teralokasi Rp15.000).
    recordPartialReturnRefund(
        order: $paid['order'],
        payment: $paid['payment'],
        variant: $paid['variant'],
        orderItemId: $paid['order_item_id'],
        refundSucceededAtWib: $date->addHours(2),
        restocked: true,
        refundAmount: 135_000,
    );

    $snapshot = app(KpiReadModel::class)->summary(KpiPeriod::fromDates('2026-12-06', '2026-12-06'));

    expect($snapshot->revenue)->toBe(270_000)
        ->and($snapshot->refundItemAmount)->toBe(135_000)
        ->and($snapshot->netRevenue())->toBe(135_000)
        ->and($snapshot->shippingRevenue)->toBe(15_000)
        ->and($snapshot->hppTotal)->toBe(80_000)
        ->and($snapshot->storeShippingCost)->toBe(3_000)
        ->and($snapshot->paymentFeeTotal)->toBe(4_000)
        ->and($snapshot->contributionProfit)->toBe(48_000)
        ->and($snapshot->averageOrderValue)->toBe(270_000)
        ->and($snapshot->returns)->toBe(1);

    // Contoh tambahan: bila barang TIDAK layak direstock, HPP tidak dibalik (tetap Rp160.000 => profit -32.000).
    $nextDate = CarbonImmutable::parse('2026-12-07 11:00:00', 'Asia/Jakarta');
    $second = createPrdPaidExample($nextDate);

    recordPartialReturnRefund(
        order: $second['order'],
        payment: $second['payment'],
        variant: $second['variant'],
        orderItemId: $second['order_item_id'],
        refundSucceededAtWib: $nextDate->addHour(),
        restocked: false,
        refundAmount: 135_000,
    );

    $nonRestockSnapshot = app(KpiReadModel::class)->summary(KpiPeriod::fromDates('2026-12-07', '2026-12-07'));

    expect($nonRestockSnapshot->netRevenue())->toBe(135_000)
        ->and($nonRestockSnapshot->hppTotal)->toBe(160_000)
        ->and($nonRestockSnapshot->contributionProfit)->toBe(-32_000);
});

it('AC-14.8 applies refund in the refund period without altering the original order period', function () {
    $orderDate = CarbonImmutable::parse('2026-11-28 14:00:00', 'Asia/Jakarta');
    $refundDate = CarbonImmutable::parse('2026-12-02 09:00:00', 'Asia/Jakarta');

    $paid = createPrdPaidExample($orderDate);

    recordPartialReturnRefund(
        order: $paid['order'],
        payment: $paid['payment'],
        variant: $paid['variant'],
        orderItemId: $paid['order_item_id'],
        refundSucceededAtWib: $refundDate,
        restocked: true,
        refundAmount: 135_000,
    );

    // Periode lalu (November) tidak berubah oleh refund Desember.
    $november = app(KpiReadModel::class)->summary(KpiPeriod::fromDates('2026-11-01', '2026-11-30'));
    expect($november->revenue)->toBe(270_000)
        ->and($november->refundItemAmount)->toBe(0)
        ->and($november->netRevenue())->toBe(270_000)
        ->and($november->hppTotal)->toBe(160_000)
        ->and($november->contributionProfit)->toBe(103_000)
        ->and($november->returns)->toBe(0);

    // Periode refund (Desember) mencatat pengurangan omzet bersih dan pembalikan HPP.
    $december = app(KpiReadModel::class)->summary(KpiPeriod::fromDates('2026-12-01', '2026-12-05'));
    expect($december->orderCount)->toBe(0)
        ->and($december->revenue)->toBe(0)
        ->and($december->refundItemAmount)->toBe(135_000)
        ->and($december->netRevenue())->toBe(-135_000)
        ->and($december->hppTotal)->toBe(-80_000)
        ->and($december->contributionProfit)->toBe(-55_000)
        ->and($december->returns)->toBe(1);
});

it('AC-14.8 matches PRD §12A Example 3 (Cancel / Expired before paid enters zero metrics)', function () {
    $date = CarbonImmutable::parse('2026-12-08 09:00:00', 'Asia/Jakarta');

    $expired = app(OpenOrder::class)->handle([
        'customer_name' => 'Expired Buyer',
        'customer_email' => 'expired@example.test',
        'payment_method' => PaymentMethod::Online,
        'subtotal' => 400_000,
        'discount_total' => 20_000,
        'shipping_fee' => 18_000,
        'total' => 398_000,
    ], [
        [
            'sku' => 'EXP-01',
            'product_name' => 'Produk Expired',
            'quantity' => 2,
            'unit_price' => 200_000,
            'discount_amount' => 20_000,
            'line_total' => 380_000,
            'unit_hpp' => 90_000,
        ],
    ]);
    $expired->forceFill([
        'status' => OrderStatus::Expired,
        'placed_at' => $date->utc(),
    ])->save();

    Payment::query()->create([
        'order_id' => $expired->id,
        'provider' => 'mock',
        'method' => 'va',
        'status' => PaymentStatus::Expired,
        'amount' => 398_000,
        'refunded_amount' => 0,
        'idempotency_key' => 'PAY-EXP-001',
    ]);

    $snapshot = app(KpiReadModel::class)->summary(KpiPeriod::fromDates('2026-12-08', '2026-12-08'));

    expect($snapshot->revenue)->toBe(0)
        ->and($snapshot->netRevenue())->toBe(0)
        ->and($snapshot->shippingRevenue)->toBe(0)
        ->and($snapshot->orderCount)->toBe(0)
        ->and($snapshot->averageOrderValue)->toBe(0)
        ->and($snapshot->hppTotal)->toBe(0)
        ->and($snapshot->contributionProfit)->toBe(0)
        ->and($snapshot->topProducts)->toBe([])
        ->and($snapshot->campaignSources)->toBe([]);
});

it('AC-14.8 matches PRD §12A Example 4 (COD collected is excluded until settled at settled_at)', function () {
    $placedAt = CarbonImmutable::parse('2026-12-01 10:00:00', 'Asia/Jakarta');
    $settledAt = CarbonImmutable::parse('2026-12-04 16:00:00', 'Asia/Jakarta');

    $order = app(OpenOrder::class)->handle([
        'customer_name' => 'Pelanggan COD',
        'customer_email' => 'cod@example.test',
        'payment_method' => PaymentMethod::Cod,
        'subtotal' => 300_000,
        'discount_total' => 30_000,
        'shipping_fee' => 15_000,
        'total' => 285_000,
    ], [
        [
            'sku' => 'COD-01',
            'product_name' => 'Tunik COD',
            'quantity' => 2,
            'unit_price' => 150_000,
            'discount_amount' => 30_000,
            'line_total' => 270_000,
            'unit_hpp' => 80_000,
        ],
    ]);
    $order->forceFill([
        'status' => OrderStatus::Delivered,
        'placed_at' => $placedAt->utc(),
    ])->save();

    app(ProfitSnapshots::class)->recordPaymentFee($order->id, 0);
    app(ProfitSnapshots::class)->recordActualShipping($order->id, 18_000);
    $profitSnapshot = OrderProfitSnapshot::query()->where('order_id', $order->id)->firstOrFail();
    $profitSnapshot->hpp_complete = true;
    $profitSnapshot->recalculate();
    $profitSnapshot->save();

    $settlement = CodSettlement::query()->where('order_id', $order->id)->first();
    if ($settlement === null) {
        $payment = Payment::query()->create([
            'order_id' => $order->id,
            'provider' => 'cod',
            'method' => 'cod',
            'status' => PaymentStatus::Pending,
            'amount' => 285_000,
            'refunded_amount' => 0,
            'idempotency_key' => 'PAY-COD-141',
        ]);

        $settlement = CodSettlement::query()->create([
            'payment_id' => $payment->id,
            'order_id' => $order->id,
            'courier_code' => 'MOCK-REG',
            'expected_amount' => 285_000,
            'collected_amount' => 285_000,
            'status' => CodSettlementStatus::Collected,
            'collected_at' => toDbTimestamp($placedAt->addDay()),
        ]);
    } else {
        $settlement->forceFill([
            'collected_amount' => 285_000,
            'status' => CodSettlementStatus::Collected,
            'collected_at' => toDbTimestamp($placedAt->addDay()),
            'settled_at' => null,
        ])->save();
    }

    // Saat delivered & collected, COD belum diakui pada periode mana pun.
    $beforeSettle = app(KpiReadModel::class)->summary(KpiPeriod::fromDates('2026-12-01', '2026-12-05'));
    expect($beforeSettle->orderCount)->toBe(0)
        ->and($beforeSettle->revenue)->toBe(0);

    // Setelah settled pada 4 Desember, order COD diakui di tanggal settled_at (bukan placed_at).
    $settlement->forceFill([
        'status' => CodSettlementStatus::Settled,
        'settled_amount' => 285_000,
        'settled_at' => toDbTimestamp($settledAt),
    ])->save();
    $settlement->payment->forceFill([
        'status' => PaymentStatus::Paid,
        'paid_at' => toDbTimestamp($settledAt),
    ])->save();

    $placedWindow = app(KpiReadModel::class)->summary(KpiPeriod::fromDates('2026-12-01', '2026-12-03'));
    expect($placedWindow->orderCount)->toBe(0)
        ->and($placedWindow->revenue)->toBe(0);

    $settledWindow = app(KpiReadModel::class)->summary(KpiPeriod::fromDates('2026-12-04', '2026-12-04'));
    expect($settledWindow->orderCount)->toBe(1)
        ->and($settledWindow->revenue)->toBe(270_000)
        ->and($settledWindow->shippingRevenue)->toBe(15_000)
        ->and($settledWindow->hppTotal)->toBe(160_000)
        ->and($settledWindow->storeShippingCost)->toBe(3_000)
        ->and($settledWindow->contributionProfit)->toBe(107_000)
        ->and($settledWindow->averageOrderValue)->toBe(270_000)
        ->and($settledWindow->profitComplete)->toBeTrue();
});

it('AC-14.8 respects Asia/Jakarta date boundaries and computes AOV without shipping', function () {
    // 23:30 WIB tanggal 9 Des (= 16:30 UTC) vs 00:30 WIB tanggal 10 Des (= 17:30 UTC):
    // keduanya sama-sama 9 Des di UTC, tetapi berbeda hari di Asia/Jakarta.
    createPrdPaidExample(CarbonImmutable::parse('2026-12-09 23:30:00', 'Asia/Jakarta'));
    createPrdPaidExample(CarbonImmutable::parse('2026-12-10 00:30:00', 'Asia/Jakarta'));

    // Tambah 1 order lagi di 10 Des dengan omzet Rp130.000 + ongkir Rp20.000
    // => total omzet 10 Des = 270.000 + 130.000 = 400.000; AOV = 400.000 / 2 = 200.000 (tanpa ongkir).
    $order2 = app(OpenOrder::class)->handle([
        'customer_name' => 'Buyer 2',
        'customer_email' => 'buyer2@example.test',
        'payment_method' => PaymentMethod::Online,
        'subtotal' => 130_000,
        'discount_total' => 0,
        'shipping_fee' => 20_000,
        'total' => 150_000,
    ], [
        [
            'sku' => 'PRD-12A-02',
            'product_name' => 'Scarf Mecca',
            'quantity' => 1,
            'unit_price' => 130_000,
            'discount_amount' => 0,
            'line_total' => 130_000,
            'unit_hpp' => 50_000,
        ],
    ]);
    app(OrderTransitions::class)->apply($order2->id, OrderTransition::ConfirmPaid, Actor::system());
    Payment::query()->create([
        'order_id' => $order2->id,
        'provider' => 'mock',
        'method' => 'va',
        'status' => PaymentStatus::Paid,
        'amount' => 150_000,
        'refunded_amount' => 0,
        'idempotency_key' => 'PAY-WIB-2',
        'paid_at' => toDbTimestamp(CarbonImmutable::parse('2026-12-10 12:00:00', 'Asia/Jakarta')),
    ]);

    $dec9 = app(KpiReadModel::class)->summary(KpiPeriod::fromDates('2026-12-09', '2026-12-09'));
    $dec10 = app(KpiReadModel::class)->summary(KpiPeriod::fromDates('2026-12-10', '2026-12-10'));

    expect($dec9->orderCount)->toBe(1)
        ->and($dec9->revenue)->toBe(270_000)
        ->and($dec9->averageOrderValue)->toBe(270_000);

    expect($dec10->orderCount)->toBe(2)
        ->and($dec10->revenue)->toBe(400_000)
        ->and($dec10->shippingRevenue)->toBe(35_000)
        ->and($dec10->averageOrderValue)->toBe(200_000);
});

it('AC-14.3 marks incomplete HPP or missing cost components as estimate on dashboard and export', function () {
    Storage::fake('private');
    $date = CarbonImmutable::parse('2026-12-09 10:00:00', 'Asia/Jakarta');

    // HPP incomplete + payment_fee null + shipping_actual null.
    createPrdPaidExample($date, completeHpp: false, paymentFee: null, actualShipping: null);

    // Uji konsistensi threshold low stock dari Settings::get('inventory.low_stock_threshold').
    $threshold = (int) app(Settings::class)->get('inventory.low_stock_threshold', 3);
    StockBalance::factory()->create(['on_hand' => $threshold, 'reserved' => 0]);
    StockBalance::factory()->create(['on_hand' => $threshold + 1, 'reserved' => 0]);
    StockBalance::factory()->soldOut()->create();

    $owner = User::factory()->owner()->create();

    $this->actingAs($owner)
        ->get(route('admin.analytics', ['from' => '2026-12-09', 'to' => '2026-12-09']))
        ->assertOk()
        ->assertInertia(function (Assert $page) {
            $page->component('admin/analytics/dashboard')
                ->where('stock', ['low' => 1, 'out' => 1])
                ->where('returns', 0)
                ->where('metric_definition.timezone', 'Asia/Jakarta (WIB)')
                ->where('campaign_sources.0.source', 'Direct/Unknown');

            $kpis = collect($page->toArray()['props']['kpis']);
            expect($kpis->firstWhere('key', 'hpp')['hint'])->toContain('HPP incomplete')
                ->and($kpis->firstWhere('key', 'profit')['hint'])->toContain('Estimate');
        });

    // Pastikan definisi filter & disclaimer ikut tercetak pada berkas ekspor CSV (AC-14.8).
    $this->actingAs($owner)
        ->post(route('admin.analytics.exports.store'), [
            'from' => '2026-12-09',
            'to' => '2026-12-09',
            'confirm_pii' => true,
        ])
        ->assertRedirect(route('admin.analytics.exports.index'));

    $export = ReportExport::query()->sole();
    $csv = Storage::disk('private')->get($export->path);

    expect($csv)->toContain('2026-12-09 s/d 2026-12-09 (Asia/Jakarta)')
        ->and($csv)->toContain('BRULE-30')
        ->and($csv)->toContain('net_revenue')
        ->and($csv)->toContain('profit_complete');
});

it('AC-14.8 renders zero values cleanly on dashboard when period has no recognized orders', function () {
    $owner = User::factory()->owner()->create();

    $this->actingAs($owner)
        ->get(route('admin.analytics', ['from' => '2025-01-01', 'to' => '2025-01-07']))
        ->assertOk()
        ->assertInertia(function (Assert $page) {
            $page->component('admin/analytics/dashboard')
                ->where('returns', 0)
                ->where('top_products', [])
                ->where('campaign_sources', []);

            $kpis = collect($page->toArray()['props']['kpis']);
            expect($kpis->firstWhere('key', 'revenue')['value'])->toBe(0)
                ->and($kpis->firstWhere('key', 'orders')['value'])->toBe(0)
                ->and($kpis->firstWhere('key', 'aov')['value'])->toBe(0)
                ->and($kpis->firstWhere('key', 'hpp')['value'])->toBe(0)
                ->and($kpis->firstWhere('key', 'profit')['value'])->toBe(0);
        });
});

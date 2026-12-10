<?php

namespace App\Modules\Analytics\Jobs;

use App\Modules\Administration\Contracts\JobFailureReference;
use App\Modules\Administration\Contracts\Settings;
use App\Modules\Analytics\Actions\ApplyReportExportTransition;
use App\Modules\Analytics\Contracts\KpiReadModel;
use App\Modules\Analytics\Domain\KpiPeriod;
use App\Modules\Analytics\Domain\KpiSnapshot;
use App\Modules\Analytics\Domain\ReportExport;
use App\Modules\Analytics\Domain\ReportExportStatus;
use App\Modules\Analytics\Domain\ReportExportTransition;
use App\Modules\Identity\Domain\Enums\UserRole;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Membuat berkas CSV laporan di disk `private` (FR-041, ARC-03).
 *
 * Ekspor berjalan sebagai job agar laporan besar tidak memblokir request.
 * Masa berlaku berkas dibaca dari Settings (`report.export_expiry_hours`).
 * HPP/profit hanya untuk owner (FSD 2.4), sama seperti dashboard.
 */
final class BuildReportExport implements JobFailureReference, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public readonly int $exportId) {}

    public function failureReference(): array
    {
        return ['type' => 'report_export', 'id' => $this->exportId];
    }

    public function handle(
        KpiReadModel $kpis,
        Settings $settings,
        ?ApplyReportExportTransition $transitions = null,
    ): void {
        $transitions ??= app(ApplyReportExportTransition::class);
        $export = ReportExport::query()->with('requester')->find($this->exportId);

        if ($export === null) {
            return;
        }

        $started = $export->status === ReportExportStatus::Running
            ? $export
            : $transitions->handle($export->id, ReportExportTransition::Start);

        if ($started === null || $started->status !== ReportExportStatus::Running) {
            return;
        }

        try {
            $snapshot = $kpis->summary(
                KpiPeriod::fromDates(
                    $export->period_from->format('Y-m-d'),
                    $export->period_to->format('Y-m-d'),
                )
            );

            $handle = fopen('php://temp', 'r+');

            if ($handle === false) {
                throw new \RuntimeException('Tidak bisa membuat buffer CSV.');
            }

            $rows = 0;

            // <-- PERUBAHAN 1: mulai sini
            $periodLabel = sprintf(
                '%s s/d %s (Asia/Jakarta)',
                $export->period_from->format('Y-m-d'),
                $export->period_to->format('Y-m-d'),
            );

            foreach ($this->rows($snapshot, $export->requester?->role === UserRole::Owner, $periodLabel) as $row) {
                fputcsv($handle, array_map(self::safeCsvValue(...), $row), escape: '\\');
                $rows++;
            }
            // <-- PERUBAHAN 1: sampai sini

            rewind($handle);
            $csv = (string) stream_get_contents($handle);
            fclose($handle);

            $path = sprintf(
                'reports/%s-%s-%s-%s.csv',
                $export->report,
                $export->period_from->format('Ymd'),
                $export->period_to->format('Ymd'),
                $export->id,
            );

            if (! Storage::disk('private')->put($path, $csv)) {
                throw new \RuntimeException('Gagal menyimpan berkas ekspor pada private disk.');
            }

            $hours = (int) $settings->get('report.export_expiry_hours', 24);

            $transitions->handle($export->id, ReportExportTransition::Complete, [
                'path' => $path,
                'rows' => $rows,
                'failure_reason' => null,
                'completed_at' => now(),
                'expires_at' => now()->addHours($hours),
            ]);
        } catch (Throwable $exception) {
            $transitions->handle($export->id, ReportExportTransition::Fail, [
                'failure_reason' => mb_substr($exception->getMessage(), 0, 480),
            ]);

            throw $exception;
        }
    }

    /**
     * Hindari formula injection ketika data CSV dibuka di aplikasi spreadsheet.
     */
    private static function safeCsvValue(int|string $value): int|string
    {
        if (is_string($value) && preg_match('/^\s*[=+\-@]/', $value) === 1) {
            return "'".$value;
        }

        return $value;
    }

    /**
     * Baris CSV: metadata filter/definisi, ringkasan KPI, produk teratas, dan sumber campaign.
     *
     * @return list<list<int|string>>
     */
    // <-- PERUBAHAN 2: seluruh method rows()
    private function rows(KpiSnapshot $snapshot, bool $includeProfit, string $periodLabel): array
    {
        $rows = [
            ['Bagian', 'Kunci', 'Label', 'Nilai'],
            ['definisi', 'period', 'Periode filter', $periodLabel],
            ['definisi', 'recognition', 'Basis pengakuan', 'Online paid (paid_at) & COD settled (settled_at); shipping charged terpisah'],
            ['definisi', 'disclaimer', 'Catatan', 'Metrik operasional (estimate), bukan laporan akuntansi formal (BRULE-30)'],
            ['ringkasan', 'revenue', 'Omzet operasional', $snapshot->revenue],
            ['ringkasan', 'refund_item_amount', 'Refund bagian item periode ini', $snapshot->refundItemAmount],
            ['ringkasan', 'net_revenue', 'Omzet bersih', $snapshot->netRevenue()],
            ['ringkasan', 'shipping_revenue', 'Ongkir dibayar pelanggan', $snapshot->shippingRevenue],
            ['ringkasan', 'order_count', 'Order diakui', $snapshot->orderCount],
            ['ringkasan', 'average_order_value', 'AOV', $snapshot->averageOrderValue],
        ];

        if ($includeProfit) {
            $rows[] = ['ringkasan', 'hpp_total', 'HPP / COGS', $snapshot->hppTotal];
            $rows[] = ['ringkasan', 'store_shipping_cost', 'Biaya ongkir toko', $snapshot->storeShippingCost];
            $rows[] = ['ringkasan', 'payment_fee_total', 'Payment fee', $snapshot->paymentFeeTotal];
            $rows[] = ['ringkasan', 'contribution_profit', 'Contribution profit', $snapshot->contributionProfit];
            $rows[] = ['ringkasan', 'profit_complete', 'Profit lengkap', $snapshot->profitComplete ? 'ya' : 'tidak'];
        }

        $rows[] = ['ringkasan', 'low_stock_skus', 'SKU menipis', $snapshot->lowStockSkus];
        $rows[] = ['ringkasan', 'out_of_stock_skus', 'SKU habis', $snapshot->outOfStockSkus];
        $rows[] = ['ringkasan', 'returns', 'Retur', $snapshot->returns ?? ''];

        foreach ($snapshot->topProducts as $product) {
            $rows[] = ['produk_teratas', $product['sku'], $product['product_name'], $product['quantity'].'|'.$product['revenue']];
        }

        foreach ($snapshot->campaignSources as $source) {
            $rows[] = ['sumber_campaign', $source['source'], 'order|omzet', $source['orders'].'|'.$source['revenue']];
        }

        return $rows;
    }
}

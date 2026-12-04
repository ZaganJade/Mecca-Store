<?php

namespace App\Modules\Analytics\Jobs;

use App\Modules\Administration\Contracts\Settings;
use App\Modules\Analytics\Contracts\KpiReadModel;
use App\Modules\Analytics\Domain\KpiPeriod;
use App\Modules\Analytics\Domain\KpiSnapshot;
use App\Modules\Analytics\Domain\ReportExport;
use App\Modules\Analytics\Domain\ReportExportStatus;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Membuat berkas CSV laporan di disk `private` (FR-041, ARC-03).
 *
 * Ekspor berjalan sebagai job agar laporan besar tidak memblokir request.
 * Masa berlaku berkas dibaca dari Settings (`report.export_expiry_hours`).
 */
final class BuildReportExport implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public readonly int $exportId) {}

    public function handle(KpiReadModel $kpis, Settings $settings): void
    {
        $export = ReportExport::query()->find($this->exportId);

        if ($export === null || $export->status === ReportExportStatus::Completed) {
            return;
        }

        $export->forceFill(['status' => ReportExportStatus::Processing])->save();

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

            foreach ($this->rows($snapshot) as $row) {
                fputcsv($handle, array_map(self::safeCsvValue(...), $row), escape: '\\');
                $rows++;
            }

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

            $export->forceFill([
                'status' => ReportExportStatus::Completed,
                'path' => $path,
                'rows' => $rows,
                'failure_reason' => null,
                'completed_at' => now(),
                'expires_at' => now()->addHours($hours),
            ])->save();
        } catch (Throwable $exception) {
            $export->forceFill([
                'status' => ReportExportStatus::Failed,
                'failure_reason' => mb_substr($exception->getMessage(), 0, 480),
            ])->save();

            throw $exception;
        }
    }

    /**
     * Hindari formula injection ketika data CSV dibuka di aplikasi spreadsheet.
     */
    private static function safeCsvValue(int|string $value): int|string
    {
        if (is_string($value) && preg_match('/^\\s*[=+\\-@]/', $value) === 1) {
            return "'".$value;
        }

        return $value;
    }

    /**
     * Baris CSV: ringkasan KPI, lalu produk teratas dan sumber campaign.
     *
     * @return list<list<int|string>>
     */
    private function rows(KpiSnapshot $snapshot): array
    {
        $rows = [
            ['Bagian', 'Kunci', 'Label', 'Nilai'],
            ['ringkasan', 'revenue', 'Omzet operasional', $snapshot->revenue],
            ['ringkasan', 'shipping_revenue', 'Ongkir dibayar pelanggan', $snapshot->shippingRevenue],
            ['ringkasan', 'order_count', 'Order diakui', $snapshot->orderCount],
            ['ringkasan', 'average_order_value', 'AOV', $snapshot->averageOrderValue],
            ['ringkasan', 'hpp_total', 'HPP / COGS', $snapshot->hppTotal],
            ['ringkasan', 'contribution_profit', 'Contribution profit', $snapshot->contributionProfit],
            ['ringkasan', 'profit_complete', 'Profit lengkap', $snapshot->profitComplete ? 'ya' : 'tidak'],
            ['ringkasan', 'low_stock_skus', 'SKU menipis', $snapshot->lowStockSkus],
            ['ringkasan', 'out_of_stock_skus', 'SKU habis', $snapshot->outOfStockSkus],
            ['ringkasan', 'returns', 'Retur', $snapshot->returns ?? ''],
        ];

        foreach ($snapshot->topProducts as $product) {
            $rows[] = ['produk_teratas', $product['sku'], $product['product_name'], $product['quantity'].'|'.$product['revenue']];
        }

        foreach ($snapshot->campaignSources as $source) {
            $rows[] = ['sumber_campaign', $source['source'], 'order|omzet', $source['orders'].'|'.$source['revenue']];
        }

        return $rows;
    }
}

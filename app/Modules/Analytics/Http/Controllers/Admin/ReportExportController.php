<?php

namespace App\Modules\Analytics\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Analytics\Actions\ApplyReportExportTransition;
use App\Modules\Analytics\Domain\KpiPeriod;
use App\Modules\Analytics\Domain\ReportExport;
use App\Modules\Analytics\Domain\ReportExportStatus;
use App\Modules\Analytics\Domain\ReportExportTransition;
use App\Modules\Analytics\Jobs\BuildReportExport;
use App\Support\JakartaTime;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Ekspor laporan CSV dari dashboard (FR-041, AC-14.5, AKS-11).
 *
 * Permintaan dijalankan sebagai job async; berkas disimpan di disk `private` dan
 * hanya bisa diunduh lewat signed URL yang berlaku terbatas. Karena laporan memuat
 * data penjualan (PII operasional), permintaan wajib disertai konfirmasi eksplisit.
 */
class ReportExportController extends Controller
{
    public function index(Request $request): Response
    {
        $exports = ReportExport::query()
            ->where('requested_by', $request->user()->id)
            ->orderByDesc('id')
            ->limit(20)
            ->get()
            ->map(fn (ReportExport $export): array => $this->toArray($export))
            ->values()
            ->all();

        return Inertia::render('admin/analytics/exports', [
            'exports' => $exports,
            'period' => $request->session()->get('export_period'),
        ]);
    }

    public function store(Request $request, AuditLog $auditLog): RedirectResponse
    {
        $data = $request->validate([
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
            'confirm_pii' => ['accepted'],
        ], [
            'confirm_pii.accepted' => 'Konfirmasi diperlukan karena laporan memuat data penjualan.',
        ]);

        $period = KpiPeriod::fromDates($data['from'], $data['to']);

        $export = ReportExport::query()->create([
            'report' => 'kpi',
            'status' => ReportExportStatus::Queued,
            'period_from' => $period->from->format('Y-m-d'),
            'period_to' => $period->to->format('Y-m-d'),
            'requested_by' => $request->user()->id,
        ]);

        $auditLog->record(
            actorId: $request->user()->id,
            actorRole: $request->user()->role->value,
            action: 'report.export_requested',
            objectType: 'report_export',
            objectId: (string) $export->id,
            after: ['from' => $data['from'], 'to' => $data['to'], 'report' => 'kpi'],
            ipAddress: $request->ip(),
        );

        BuildReportExport::dispatch($export->id);

        return redirect()
            ->route('admin.analytics.exports.index')
            ->with('status', 'Ekspor sedang disiapkan. Muat ulang halaman untuk melihat hasilnya.')
            ->with('export_period', ['from' => $data['from'], 'to' => $data['to']]);
    }

    public function download(
        Request $request,
        ReportExport $export,
        ApplyReportExportTransition $transitions,
    ): StreamedResponse {
        // Signed URL membatasi siapa dan sampai kapan berkas bisa diambil.
        abort_unless($request->hasValidSignature(), 403);
        abort_unless($export->requested_by === $request->user()->id, 403);

        if ($export->status === ReportExportStatus::Completed && ! $export->isDownloadable()) {
            $expired = $transitions->handle($export->id, ReportExportTransition::Expire);
            if ($expired?->status === ReportExportStatus::Expired && $expired->path !== null) {
                Storage::disk('private')->delete($expired->path);
            }
        }

        abort_unless($export->refresh()->isDownloadable(), 410);
        abort_unless($export->path !== null && Storage::disk('private')->exists($export->path), 404);

        return Storage::disk('private')->download(
            $export->path,
            basename($export->path),
            ['Content-Type' => 'text/csv; charset=UTF-8'],
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function toArray(ReportExport $export): array
    {
        return [
            'id' => $export->id,
            'report' => $export->report,
            'status' => $export->status->value,
            'status_label' => $export->status->label(),
            'period_from' => $export->period_from->format('Y-m-d'),
            'period_to' => $export->period_to->format('Y-m-d'),
            'rows' => $export->rows,
            'failure_reason' => $export->failure_reason,
            'requested_at_display' => JakartaTime::format($export->created_at),
            'expires_at_display' => JakartaTime::format($export->expires_at),
            'download_url' => $export->isDownloadable()
                ? URL::temporarySignedRoute(
                    'admin.analytics.exports.download',
                    $export->expires_at ?? now()->addHour(),
                    ['export' => $export->id],
                )
                : null,
        ];
    }
}

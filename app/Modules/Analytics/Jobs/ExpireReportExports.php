<?php

namespace App\Modules\Analytics\Jobs;

use App\Modules\Analytics\Actions\ApplyReportExportTransition;
use App\Modules\Analytics\Domain\ReportExport;
use App\Modules\Analytics\Domain\ReportExportStatus;
use App\Modules\Analytics\Domain\ReportExportTransition;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;

/**
 * Menutup masa berlaku ekspor (FSD 5.3.6, FR-041).
 *
 * Status berubah completed → expired setelah `expires_at`; berkas privat
 * dihapus sebisanya. Idempotent karena hanya menyasar status completed.
 */
final class ExpireReportExports implements ShouldQueue
{
    use Queueable;

    public function handle(ApplyReportExportTransition $transitions): void
    {
        ReportExport::query()
            ->where('status', ReportExportStatus::Completed)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->orderBy('id')
            ->lazyById(100)
            ->each(function (ReportExport $export) use ($transitions): void {
                $transitioned = $transitions->handle($export->id, ReportExportTransition::Expire);
                if ($transitioned === null || $transitioned->status !== ReportExportStatus::Expired) {
                    return;
                }

                if ($export->path !== null) {
                    Storage::disk('private')->delete($export->path);
                }
            });
    }
}

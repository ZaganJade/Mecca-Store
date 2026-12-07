<?php

namespace App\Modules\Analytics\Actions;

use App\Modules\Analytics\Domain\ReportExport;
use App\Modules\Analytics\Domain\ReportExportTransition;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Satu-satunya jalan mengubah status export job (AD-2, FSD 5.3.6).
 */
final class ApplyReportExportTransition
{
    /** @param array<string, mixed> $changes */
    public function handle(int $exportId, ReportExportTransition $transition, array $changes = []): ?ReportExport
    {
        return DB::transaction(function () use ($exportId, $transition, $changes): ?ReportExport {
            $export = ReportExport::query()->whereKey($exportId)->lockForUpdate()->first();

            if ($export === null) {
                return null;
            }

            if (! in_array($export->status, $transition->fromStatuses(), true)) {
                // Job retry boleh melihat status yang sudah final; bukan error user.
                if ($export->status->isFinal()) {
                    return $export;
                }

                throw ValidationException::withMessages([
                    'status' => 'Status ekspor '.$export->status->label().' tidak dapat dipindah ke '.$transition->to()->label().'.',
                ]);
            }

            $export->forceFill([...$changes, 'status' => $transition->to()])->save();

            return $export->refresh();
        }, 3);
    }
}

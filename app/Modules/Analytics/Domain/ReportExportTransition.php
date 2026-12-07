<?php

namespace App\Modules\Analytics\Domain;

/**
 * Matriks status export job FSD 5.3.6: queued → running/completed/failed,
 * completed → expired. Transisi lain ditolak server-side.
 */
enum ReportExportTransition: string
{
    case Start = 'start';
    case Complete = 'complete';
    case Fail = 'fail';
    case Expire = 'expire';

    /** @return list<ReportExportStatus> */
    public function fromStatuses(): array
    {
        return match ($this) {
            // Retry job setelah gagal boleh memulai ulang, bukan status final diam.
            self::Start => [ReportExportStatus::Queued, ReportExportStatus::Failed],
            self::Complete, self::Fail => [ReportExportStatus::Processing],
            self::Expire => [ReportExportStatus::Completed],
        };
    }

    public function to(): ReportExportStatus
    {
        return match ($this) {
            self::Start => ReportExportStatus::Processing,
            self::Complete => ReportExportStatus::Completed,
            self::Fail => ReportExportStatus::Failed,
            self::Expire => ReportExportStatus::Expired,
        };
    }
}

<?php

namespace App\Modules\Analytics\Domain;

/**
 * Status permintaan ekspor laporan (FR-041, ARC-03).
 */
enum ReportExportStatus: string
{
    case Queued = 'queued';
    case Processing = 'processing';
    case Completed = 'completed';
    case Failed = 'failed';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::Queued => 'Menunggu diproses',
            self::Processing => 'Sedang disiapkan',
            self::Completed => 'Siap diunduh',
            self::Failed => 'Gagal',
            self::Expired => 'Kedaluwarsa',
        };
    }

    public function isDownloadable(): bool
    {
        return $this === self::Completed;
    }

    public function isFinal(): bool
    {
        return in_array($this, [self::Completed, self::Failed, self::Expired], true);
    }
}

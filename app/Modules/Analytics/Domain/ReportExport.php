<?php

namespace App\Modules\Analytics\Domain;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Permintaan ekspor laporan CSV (FR-041). File disimpan di disk `private` dan
 * hanya bisa diunduh pemohon lewat signed URL selama belum kedaluwarsa.
 *
 * @property int $id
 * @property string $report
 * @property ReportExportStatus $status
 * @property CarbonImmutable $period_from
 * @property CarbonImmutable $period_to
 * @property string|null $path
 * @property int $rows
 * @property string|null $failure_reason
 * @property int|null $requested_by
 * @property CarbonImmutable|null $expires_at
 * @property CarbonImmutable|null $completed_at
 */
#[Fillable([
    'report',
    'status',
    'period_from',
    'period_to',
    'path',
    'rows',
    'failure_reason',
    'requested_by',
    'expires_at',
    'completed_at',
])]
class ReportExport extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ReportExportStatus::class,
            'period_from' => 'immutable_date',
            'period_to' => 'immutable_date',
            'rows' => 'integer',
            'expires_at' => 'immutable_datetime',
            'completed_at' => 'immutable_datetime',
        ];
    }

    /**
     * Masih bisa diunduh? File harus selesai dan belum lewat masa berlaku.
     */
    public function isDownloadable(): bool
    {
        return $this->status->isDownloadable()
            && $this->path !== null
            && $this->expires_at !== null
            && $this->expires_at->isFuture();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }
}

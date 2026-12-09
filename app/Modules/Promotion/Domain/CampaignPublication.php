<?php

namespace App\Modules\Promotion\Domain;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $campaign_id
 * @property string $channel
 * @property string $status queued|published|failed
 * @property string|null $mode
 * @property string|null $post_ref
 * @property string|null $error_code
 * @property int $attempts
 * @property CarbonImmutable|null $published_at
 * @property CarbonImmutable $created_at
 */
#[Fillable(['campaign_id', 'channel', 'status', 'mode', 'post_ref', 'error_code', 'attempts', 'published_at'])]
class CampaignPublication extends Model
{
    public const STATUS_QUEUED = 'queued';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_FAILED = 'failed';

    /** Owner sudah memasang kredensial API resmi (AC-16.6, OQ-11). */
    public static function apiEnabled(): bool
    {
        return filled(config('services.social_publisher.token'));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'attempts' => 'integer',
            'published_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<Campaign, $this>
     */
    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }
}

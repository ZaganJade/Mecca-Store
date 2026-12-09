<?php

namespace App\Modules\Promotion\Domain;

use Database\Factories\CampaignFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $code
 * @property string $name
 * @property string $source
 * @property string $medium
 * @property string $destination_path
 * @property string|null $caption
 * @property string $mode
 * @property string|null $post_ref
 * @property int|null $created_by
 */
#[Fillable(['code', 'name', 'source', 'medium', 'destination_path', 'caption', 'mode', 'post_ref', 'idempotency_key', 'created_by'])]
class Campaign extends Model
{
    /** @use HasFactory<CampaignFactory> */
    use HasFactory;

    protected static function newFactory(): CampaignFactory
    {
        return CampaignFactory::new();
    }

    /**
     * Riwayat publikasi otomatis (Story 16.2).
     *
     * @return HasMany<CampaignPublication, $this>
     */
    public function publications(): HasMany
    {
        return $this->hasMany(CampaignPublication::class);
    }

    public function link(): string
    {
        return rtrim((string) config('app.url'), '/').$this->destination_path.'?'.http_build_query([
            'utm_source' => $this->source, 'utm_medium' => $this->medium, 'utm_campaign' => $this->code,
        ], '', '&', PHP_QUERY_RFC3986);
    }
}

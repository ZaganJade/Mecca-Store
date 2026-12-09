<?php

namespace App\Modules\Promotion\Http\Resources;

use App\Modules\Promotion\Domain\Campaign;
use App\Modules\Promotion\Domain\CampaignPublication;
use App\Support\JakartaTime;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Campaign */
class CampaignResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id, 'name' => $this->name, 'source' => $this->source,
            'medium' => $this->medium, 'caption' => $this->caption, 'mode' => $this->mode,
            'campaign_url' => $this->link(),
            // Riwayat publikasi otomatis terbaru (AC-16.5); kosong untuk campaign manual.
            'publications' => $this->relationLoaded('publications')
                ? $this->publications->map(fn (CampaignPublication $p): array => [
                    'id' => $p->id,
                    'channel' => $p->channel,
                    'status' => $p->status,
                    'mode' => $p->mode,
                    'post_ref' => $p->post_ref,
                    'error_code' => $p->error_code,
                    'attempts' => $p->attempts,
                    'published_at' => JakartaTime::format($p->published_at),
                    'created_at' => JakartaTime::format($p->created_at),
                ])->values()->all()
                : [],
        ];
    }
}

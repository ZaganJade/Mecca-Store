<?php

namespace App\Modules\Promotion\Http\Resources;

use App\Modules\Promotion\Domain\Campaign;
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
        ];
    }
}

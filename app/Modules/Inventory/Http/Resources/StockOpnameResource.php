<?php

namespace App\Modules\Inventory\Http\Resources;

use App\Modules\Inventory\Domain\StockOpname;
use App\Support\JakartaTime;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin StockOpname
 */
class StockOpnameResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'notes' => $this->notes,
            'creator_name' => $this->creator?->name,
            'decider_name' => $this->decider?->name,
            'decision_reason' => $this->decision_reason,
            'lines_count' => (int) ($this->lines_count ?? 0),
            'variance_total' => (int) ($this->variance_total ?? 0),
            'variance_value_total' => (int) ($this->variance_value_total ?? 0),
            'submitted_at_display' => JakartaTime::format($this->submitted_at),
            'decided_at_display' => JakartaTime::format($this->decided_at),
            'created_at_display' => JakartaTime::format($this->created_at),        ];
    }
}

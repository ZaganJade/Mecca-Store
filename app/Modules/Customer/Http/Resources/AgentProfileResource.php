<?php

namespace App\Modules\Customer\Http\Resources;

use App\Modules\Customer\Domain\AgentProfile;
use App\Modules\Customer\Domain\AgentStatusHistory;
use App\Support\JakartaTime;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin AgentProfile
 */
class AgentProfileResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->whenLoaded('user', fn () => $this->user->name),
            'email' => $this->whenLoaded('user', fn () => $this->user->email),
            'business_name' => $this->business_name,
            'phone' => $this->phone,
            'city' => $this->city,
            'sales_channel' => $this->sales_channel,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'allowed_next' => array_map(fn ($status) => ['value' => $status->value, 'label' => $status->label()], $this->status->allowedNext()),
            'level' => $this->level,
            'level_label' => $this->level === null ? null : ($this->agentLevel->label ?? ucfirst($this->level)),
            'min_order_qty' => $this->min_order_qty,
            'effective_from' => $this->effective_from?->setTimezone('Asia/Jakarta')->format('Y-m-d'),
            'effective_from_display' => JakartaTime::format($this->effective_from, 'd M Y'),
            'status_reason' => $this->status_reason,
            'applied_at_display' => JakartaTime::format($this->created_at, 'd M Y'),
            'status_history' => $this->whenLoaded('statusHistories', fn () => $this->statusHistories->map(fn (AgentStatusHistory $history) => [
                'id' => $history->id,
                'from_label' => $history->from_status?->label(),
                'to_label' => $history->to_status->label(),
                'actor_name' => $history->actor->name ?? $history->actor_role,
                'reason' => $history->reason,
                'at_display' => JakartaTime::format($history->created_at),
            ])->values()->all()),
        ];
    }
}

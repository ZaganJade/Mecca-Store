<?php

namespace App\Modules\Administration\Http\Resources;

use App\Modules\Administration\Domain\ActivityLog;
use App\Modules\Administration\Infrastructure\AuditTextMasker;
use App\Support\JakartaTime;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Satu baris activity log untuk penampil owner (FR-042).
 *
 * `before_state`/`after_state` sudah dimasking saat ditulis (DatabaseAuditLog),
 * jadi resource ini tidak perlu menyaring ulang.
 *
 * @mixin ActivityLog
 */
class ActivityLogResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'action' => $this->action,
            'object_type' => $this->object_type,
            'object_id' => $this->object_id,
            'actor_name' => $this->actor?->name,
            'actor_role' => $this->actor_role,
            'before_state' => $this->before_state,
            'after_state' => $this->after_state,
            'reason' => AuditTextMasker::mask($this->reason),
            'ip_address_masked' => $this->ip_address_masked,
            'created_at_display' => JakartaTime::format($this->created_at),
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}

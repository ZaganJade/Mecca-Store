<?php

namespace App\Modules\Customer\Http\Resources;

use App\Models\User;
use App\Modules\Identity\Domain\Enums\UserStatus;
use App\Support\JakartaTime;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Baris daftar pelanggan untuk admin (FR-032, UC-017).
 *
 * @mixin User
 */
class CustomerResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'role' => $this->role->value,
            'role_label' => $this->role->label(),
            'status' => $this->isCurrentlyLocked() ? 'locked' : $this->status->value,
            'status_label' => $this->isCurrentlyLocked() ? 'Terkunci sementara' : match ($this->status) {
                UserStatus::Active => 'Aktif',
                UserStatus::Inactive => 'Nonaktif',
                UserStatus::Locked => 'Terkunci',
            },
            'orders_count' => (int) ($this->orders_count ?? 0),
            'registered_at_display' => JakartaTime::format($this->created_at),
        ];
    }
}

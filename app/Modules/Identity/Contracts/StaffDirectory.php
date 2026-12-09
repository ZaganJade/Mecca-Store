<?php

namespace App\Modules\Identity\Contracts;

use App\Models\User;
use App\Modules\Identity\Domain\Enums\UserRole;
use App\Modules\Identity\Domain\Enums\UserStatus;

/** Penerima notifikasi operasional: admin dan owner yang tidak dinonaktifkan. */
final class StaffDirectory
{
    /**
     * @return array<int, string> user id => email
     */
    public function emails(): array
    {
        return User::query()
            ->whereIn('role', [UserRole::Admin, UserRole::Owner])
            ->where('status', '!=', UserStatus::Inactive)
            ->orderBy('id')
            ->pluck('email', 'id')
            ->all();
    }
}

<?php

namespace App\Modules\Identity\Actions;

use App\Models\User;
use App\Modules\Identity\Contracts\IdentityAbilities;
use Illuminate\Support\Facades\Gate;

/**
 * Hapus akun sendiri dari pengaturan profil. Hanya pelanggan/agen: staf
 * ditolak agar akses owner terakhir tidak hilang (SEC-03).
 */
final class DeleteOwnAccount
{
    public function handle(User $user): void
    {
        Gate::forUser($user)->authorize(IdentityAbilities::SHOP);

        $user->delete();
    }
}

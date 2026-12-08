<?php

namespace App\Modules\Identity\Infrastructure;

use App\Models\User;
use App\Modules\Identity\Contracts\IdentityAbilities;
use App\Modules\Identity\Domain\Enums\UserRole;
use Illuminate\Support\Facades\Gate;

/**
 * Gate dasar per peran (FR-003, AD-5). Dipakai di route (`can:access-admin`),
 * service, dan dibagikan ke Inertia agar menu ikut dibatasi.
 */
final class IdentityGates
{
    public const ACCESS_ADMIN = IdentityAbilities::ACCESS_ADMIN;

    public const OWNER_ONLY = IdentityAbilities::OWNER_ONLY;

    public const SHOP = IdentityAbilities::SHOP;

    public static function register(): void
    {
        Gate::define(self::ACCESS_ADMIN, fn (User $user): bool => $user->role->isStaff());
        Gate::define(self::OWNER_ONLY, fn (User $user): bool => $user->role === UserRole::Owner);
        Gate::define(self::SHOP, fn (User $user): bool => $user->role->isShopper());
    }

    /**
     * @return array<string, bool>
     */
    public static function abilitiesFor(?User $user): array
    {
        return [
            'access_admin' => $user !== null && Gate::forUser($user)->allows(self::ACCESS_ADMIN),
            'owner' => $user !== null && Gate::forUser($user)->allows(self::OWNER_ONLY),
            'shop' => $user !== null && Gate::forUser($user)->allows(self::SHOP),
        ];
    }
}

<?php

namespace App\Modules\Identity\Infrastructure;

use App\Models\User;
use App\Modules\Identity\Contracts\IdentityAbilities;
use App\Modules\Identity\Contracts\Permission;
use App\Modules\Identity\Domain\Enums\UserRole;
use App\Modules\Identity\Domain\Models\RolePermission;
use Illuminate\Support\Facades\Gate;

/**
 * Gate per peran dan permission granular (FR-003, AD-5). Dipakai di route
 * (`can:access-admin`, `can:order.manage`), service, dan dibagikan ke Inertia
 * agar menu ikut dibatasi.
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

        foreach (Permission::cases() as $permission) {
            Gate::define($permission->value, fn (User $user): bool => in_array($permission->value, self::permissionsFor($user), true));
        }
    }

    /**
     * Owner selalu memegang semua permission, sehingga owner tidak pernah
     * terkunci oleh perubahan matriks (last-owner guard). Admin sesuai
     * `role_permissions`; role lain tidak memegang permission operasional.
     *
     * @return list<string>
     */
    public static function permissionsFor(User $user): array
    {
        $all = array_map(fn (Permission $p): string => $p->value, Permission::cases());

        return match ($user->role) {
            UserRole::Owner => $all,
            // Urut sesuai enum; baris yang bukan permission dikenal diabaikan.
            UserRole::Admin => array_values(array_intersect(
                $all,
                RolePermission::query()->where('role', UserRole::Admin->value)->pluck('permission')->all(),
            )),
            default => [],
        };
    }

    /**
     * @return array{access_admin: bool, owner: bool, shop: bool, permissions: list<string>}
     */
    public static function abilitiesFor(?User $user): array
    {
        return [
            'access_admin' => $user !== null && Gate::forUser($user)->allows(self::ACCESS_ADMIN),
            'owner' => $user !== null && Gate::forUser($user)->allows(self::OWNER_ONLY),
            'shop' => $user !== null && Gate::forUser($user)->allows(self::SHOP),
            'permissions' => $user === null ? [] : self::permissionsFor($user),
        ];
    }
}

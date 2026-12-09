<?php

namespace App\Modules\Identity\Actions;

use App\Models\User;
use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Identity\Contracts\IdentityAbilities;
use App\Modules\Identity\Contracts\Permission;
use App\Modules\Identity\Domain\Enums\UserRole;
use App\Modules\Identity\Domain\Models\RolePermission;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Owner mengatur permission role admin (AC-15.2, AKS-09). Hanya role admin
 * yang dapat diubah; owner tetap memegang semuanya.
 */
final class UpdateAdminPermissions
{
    public function __construct(private readonly AuditLog $auditLog) {}

    /**
     * @param  list<Permission>  $permissions
     * @return bool true bila ada perubahan
     */
    public function handle(User $actor, array $permissions, ?string $ipAddress = null): bool
    {
        Gate::forUser($actor)->authorize(IdentityAbilities::OWNER_ONLY);

        $next = array_values(array_unique(array_map(fn (Permission $p): string => $p->value, $permissions)));
        sort($next);

        return DB::transaction(function () use ($actor, $next, $ipAddress): bool {
            $role = UserRole::Admin->value;
            /** @var list<string> $before */
            $before = RolePermission::query()->where('role', $role)->lockForUpdate()->orderBy('permission')->pluck('permission')->all();

            if ($before === $next) {
                return false;
            }

            RolePermission::query()->where('role', $role)->whereNotIn('permission', $next)->delete();
            foreach (array_diff($next, $before) as $permission) {
                RolePermission::query()->create(['role' => $role, 'permission' => $permission]);
            }

            $this->auditLog->record(
                actorId: $actor->id,
                actorRole: $actor->role->value,
                action: 'identity.permissions_changed',
                objectType: 'role',
                objectId: $role,
                before: ['permissions' => $before],
                after: ['permissions' => $next],
                ipAddress: $ipAddress,
            );

            return true;
        });
    }
}

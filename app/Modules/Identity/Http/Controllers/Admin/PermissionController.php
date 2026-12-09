<?php

namespace App\Modules\Identity\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Identity\Actions\UpdateAdminPermissions;
use App\Modules\Identity\Contracts\Permission;
use App\Modules\Identity\Domain\Enums\UserRole;
use App\Modules\Identity\Domain\Models\RolePermission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Matriks permission role admin, hanya owner (AC-15.2). */
final class PermissionController extends Controller
{
    public function index(): Response
    {
        $granted = RolePermission::query()->where('role', UserRole::Admin->value)->pluck('permission')->all();

        return Inertia::render('admin/identity/permissions', [
            'permissions' => array_map(fn (Permission $p): array => [
                'key' => $p->value,
                'label' => $p->label(),
                'granted' => in_array($p->value, $granted, true),
            ], Permission::cases()),
        ]);
    }

    public function update(Request $request, UpdateAdminPermissions $action): RedirectResponse
    {
        /** @var array{permissions?: list<string>} $validated */
        $validated = $request->validate([
            'permissions' => ['present', 'array'],
            'permissions.*' => ['string', Rule::enum(Permission::class)],
        ]);

        /** @var User $owner */
        $owner = $request->user();
        $changed = $action->handle(
            $owner,
            array_map(fn (string $key): Permission => Permission::from($key), $validated['permissions'] ?? []),
            $request->ip(),
        );

        return to_route('admin.permissions.index')->with(
            'status',
            $changed ? 'Permission admin diperbarui dan dicatat di activity log.' : 'Tidak ada perubahan permission.',
        );
    }
}

<?php

namespace App\Modules\Identity\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Identity\Actions\CreateInternalUserAction;
use App\Modules\Identity\Actions\UpdateInternalUser;
use App\Modules\Identity\Domain\Enums\UserRole;
use App\Modules\Identity\Domain\Enums\UserStatus;
use App\Support\JakartaTime;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

/**
 * Owner mengelola pengguna internal (UC-023 langkah 1–2, AKS-09).
 */
final class InternalUserController extends Controller
{
    public function index(Request $request): Response
    {
        $users = User::query()
            ->whereIn('role', [UserRole::Owner, UserRole::Admin])
            ->orderBy('role')
            ->orderBy('name')
            ->get()
            ->map(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role->value,
                'role_label' => $user->role->label(),
                'status' => $user->isCurrentlyLocked() ? 'locked' : $user->status->value,
                'status_label' => $user->isCurrentlyLocked() ? 'Terkunci' : ($user->status === UserStatus::Active ? 'Aktif' : 'Nonaktif'),
                'two_factor_enabled' => $user->two_factor_confirmed_at !== null,
                'is_self' => $user->is($request->user()),
                'created_at_display' => JakartaTime::format($user->created_at),
            ])->values()->all();

        return Inertia::render('admin/identity/users', [
            'users' => $users,
            'roles' => [
                ['value' => UserRole::Admin->value, 'label' => UserRole::Admin->label()],
                ['value' => UserRole::Owner->value, 'label' => UserRole::Owner->label()],
            ],
        ]);
    }

    public function store(Request $request, CreateInternalUserAction $action): RedirectResponse
    {
        /** @var array{name: string, email: string, role: string, password: string, reason: string} $data */
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'role' => ['required', Rule::in([UserRole::Admin->value, UserRole::Owner->value])],
            'password' => ['required', 'string', app()->environment('local', 'testing')
                ? Password::default()
                : Password::min(12)->mixedCase()->letters()->numbers()->symbols()],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        /** @var User $owner */
        $owner = $request->user();

        try {
            $action->execute(
                $data['name'], $data['email'], $data['password'], UserRole::from($data['role']),
                actorId: $owner->id, actorRole: $owner->role->value, reason: $data['reason'], ipAddress: $request->ip(),
            );
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['email' => $e->getMessage()]);
        }

        return back()->with('success', 'Akun internal dibuat. Pengguna wajib mengaktifkan TOTP saat login pertama.');
    }

    public function update(Request $request, User $user, UpdateInternalUser $action): RedirectResponse
    {
        /** @var array{role: string, status: string, reason: string} $data */
        $data = $request->validate([
            'role' => ['required', Rule::in([UserRole::Admin->value, UserRole::Owner->value])],
            'status' => ['required', Rule::in([UserStatus::Active->value, UserStatus::Inactive->value])],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        /** @var User $owner */
        $owner = $request->user();

        try {
            $changed = $action->handle($owner, $user, UserRole::from($data['role']), UserStatus::from($data['status']), $data['reason'], $request->ip());
        } catch (DomainException $e) {
            return back()->withErrors(['user_'.$user->id => $e->getMessage()]);
        }

        return back()->with('success', $changed ? 'Pengguna internal diperbarui dan sesinya dicabut.' : 'Tidak ada perubahan.');
    }
}

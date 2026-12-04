<?php

namespace App\Modules\Identity\Actions;

use App\Models\User;
use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Identity\Domain\Enums\UserRole;
use App\Modules\Identity\Domain\Enums\UserStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use InvalidArgumentException;

final class CreateInternalUserAction
{
    public function __construct(
        private readonly AuditLog $auditLog,
    ) {}

    public function execute(
        string $name,
        string $email,
        string $password,
        UserRole $role,
        ?int $actorId = null,
        string $actorRole = 'system',
        ?string $reason = null,
        ?string $ipAddress = null,
    ): User {
        if (! in_array($role, [UserRole::Owner, UserRole::Admin], true)) {
            throw new InvalidArgumentException(
                "Role '{$role->value}' bukan akun internal. Hanya 'owner' atau 'admin' yang diizinkan.",
            );
        }

        $normalizedEmail = Str::lower(trim($email));
        $trimmedName = trim($name);

        return DB::transaction(function () use (
            $trimmedName,
            $normalizedEmail,
            $password,
            $role,
            $actorId,
            $actorRole,
            $reason,
            $ipAddress,
        ): User {
            if (User::query()->where('email', $normalizedEmail)->exists()) {
                throw new InvalidArgumentException("Email '{$normalizedEmail}' sudah terdaftar.");
            }

            $user = new User;
            $user->forceFill([
                'name' => $trimmedName,
                'email' => $normalizedEmail,
                'email_verified_at' => now(),
                'password' => Hash::make($password),
                'role' => $role,
                'status' => UserStatus::Active,
                'failed_login_attempts' => 0,
            ])->save();

            $this->auditLog->record(
                actorId: $actorId,
                actorRole: $actorRole,
                action: 'identity.internal_user_created',
                objectType: 'user',
                objectId: (string) $user->id,
                after: [
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role->value,
                    'status' => $user->status->value,
                ],
                reason: $reason,
                ipAddress: $ipAddress,
            );

            return $user;
        });
    }
}

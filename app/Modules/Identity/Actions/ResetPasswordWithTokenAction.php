<?php

namespace App\Modules\Identity\Actions;

use App\Models\User;
use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Identity\Domain\Enums\UserStatus;
use App\Modules\Identity\Domain\Models\AuthSession;
use App\Modules\Identity\Domain\Models\AuthToken;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class ResetPasswordWithTokenAction
{
    public function __construct(
        private readonly AuditLog $auditLog,
    ) {}

    public function execute(
        string $email,
        string $plainToken,
        string $newPassword,
        ?string $ipAddress = null,
    ): User {
        $normalizedEmail = Str::lower(trim($email));
        $tokenHash = hash('sha256', $plainToken);

        return DB::transaction(function () use ($normalizedEmail, $tokenHash, $newPassword, $ipAddress): User {
            $user = User::query()
                ->where('email', $normalizedEmail)
                ->lockForUpdate()
                ->first();

            if ($user === null || $user->status === UserStatus::Inactive) {
                throw ValidationException::withMessages([
                    'email' => ['Tautan reset kata sandi tidak valid. Silakan ajukan permintaan ulang.'],
                ]);
            }

            $token = AuthToken::query()
                ->where('user_id', $user->id)
                ->where('type', AuthToken::TYPE_PASSWORD_RESET)
                ->where('token_hash', $tokenHash)
                ->lockForUpdate()
                ->first();

            if ($token === null || $token->isUsed()) {
                throw ValidationException::withMessages([
                    'email' => ['Tautan reset kata sandi tidak valid atau sudah digunakan. Silakan minta tautan baru.'],
                ]);
            }

            if ($token->isExpired()) {
                throw ValidationException::withMessages([
                    'email' => ['Tautan reset kata sandi sudah kedaluwarsa. Silakan minta tautan reset kata sandi baru.'],
                ]);
            }

            $token->used_at = now();
            $token->save();

            $user->forceFill([
                'password' => Hash::make($newPassword),
                'remember_token' => Str::random(60),
                'failed_login_attempts' => 0,
                'locked_until' => null,
            ])->save();

            AuthSession::query()
                ->where('user_id', $user->id)
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now()]);

            if (Config::string('session.driver') === 'database') {
                $connection = config('session.connection');

                DB::connection(is_string($connection) ? $connection : null)
                    ->table(Config::string('session.table', 'sessions'))
                    ->where('user_id', $user->id)
                    ->delete();
            }

            $this->auditLog->record(
                actorId: $user->id,
                actorRole: $user->role->value,
                action: 'auth.password_reset_completed',
                objectType: 'user',
                objectId: (string) $user->id,
                ipAddress: $ipAddress,
            );

            return $user;
        });
    }
}

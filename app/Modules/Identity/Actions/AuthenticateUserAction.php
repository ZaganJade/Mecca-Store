<?php

namespace App\Modules\Identity\Actions;

use App\Models\User;
use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Administration\Contracts\Settings;
use App\Modules\Identity\Domain\Enums\UserStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class AuthenticateUserAction
{
    public const GENERIC_ERROR_MESSAGE = 'Email atau kata sandi tidak valid.';

    public function __construct(
        private readonly Settings $settings,
        private readonly AuditLog $auditLog,
    ) {}

    public function execute(Request $request): User
    {
        $email = Str::lower(trim((string) $request->input('email', '')));
        $password = (string) $request->input('password', '');
        $ipAddress = $request->ip();

        $maxAttempts = max(1, (int) $this->settings->get('security.lockout_attempts', 5));
        $lockoutMinutes = max(1, (int) $this->settings->get('security.lockout_minutes', 15));
        $unknownKey = 'auth:lockout:'.sha1($email.'|'.$ipAddress);

        if (RateLimiter::tooManyAttempts($unknownKey, $maxAttempts)) {
            $this->fail();
        }

        $authenticatedUser = DB::transaction(function () use ($email, $password, $ipAddress, $maxAttempts, $lockoutMinutes, $unknownKey): ?User {
            /** @var User|null $user */
            $user = User::query()
                ->where('email', $email)
                ->lockForUpdate()
                ->first();

            if ($user === null) {
                RateLimiter::hit($unknownKey, $lockoutMinutes * 60);

                return null;
            }

            if (! $user->canAuthenticate()) {
                $reason = $user->status === UserStatus::Inactive
                    ? 'account_inactive'
                    : 'account_locked';

                $this->auditLog->record(
                    actorId: $user->id,
                    actorRole: $user->role->value,
                    action: 'auth.login_blocked',
                    objectType: 'user',
                    objectId: (string) $user->id,
                    reason: $reason,
                    ipAddress: $ipAddress,
                );

                return null;
            }

            if (! Hash::check($password, $user->password)) {
                if ($user->locked_until !== null && $user->locked_until->isPast()) {
                    $user->failed_login_attempts = 0;
                    $user->locked_until = null;
                }

                $user->failed_login_attempts++;

                if ($user->failed_login_attempts >= $maxAttempts) {
                    $user->locked_until = now()->addMinutes($lockoutMinutes);

                    $this->auditLog->record(
                        actorId: $user->id,
                        actorRole: $user->role->value,
                        action: 'auth.account_locked',
                        objectType: 'user',
                        objectId: (string) $user->id,
                        after: [
                            'failed_login_attempts' => $user->failed_login_attempts,
                            'locked_until' => $user->locked_until->toIso8601String(),
                        ],
                        reason: 'max_login_attempts_exceeded',
                        ipAddress: $ipAddress,
                    );
                }

                $user->save();

                return null;
            }

            if ($user->failed_login_attempts > 0 || $user->locked_until !== null) {
                $user->failed_login_attempts = 0;
                $user->locked_until = null;
                $user->save();
            }

            RateLimiter::clear($unknownKey);

            return $user;
        });

        if ($authenticatedUser === null) {
            $this->fail();
        }

        return $authenticatedUser;
    }

    private function fail(): never
    {
        throw ValidationException::withMessages([
            'email' => [self::GENERIC_ERROR_MESSAGE],
        ]);
    }
}

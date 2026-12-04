<?php

namespace App\Modules\Identity\Actions;

use App\Models\User;
use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Administration\Contracts\Settings;
use App\Modules\Identity\Domain\Enums\UserStatus;
use App\Modules\Identity\Domain\Models\AuthToken;
use App\Modules\Notification\Contracts\EmailPort;
use App\Modules\Notification\Domain\EmailMessage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

final class RequestPasswordResetAction
{
    public function __construct(
        private readonly Settings $settings,
        private readonly EmailPort $emailPort,
        private readonly AuditLog $auditLog,
    ) {}

    public function execute(string $email, ?string $ipAddress = null): ?string
    {
        $normalizedEmail = Str::lower(trim($email));

        $user = User::query()->where('email', $normalizedEmail)->first();

        if ($user === null || $user->status === UserStatus::Inactive) {
            return null;
        }

        $ttlMinutes = max(1, (int) $this->settings->get('security.reset_token_minutes', 30));
        $plainToken = Str::random(64);
        $tokenHash = hash('sha256', $plainToken);

        $authToken = DB::transaction(function () use ($user, $tokenHash, $ttlMinutes): ?AuthToken {
            // Use the same lock order as password reset consumption.
            $lockedUser = User::query()->whereKey($user->id)->lockForUpdate()->first();

            if ($lockedUser === null || $lockedUser->status === UserStatus::Inactive || $lockedUser->email !== $user->email) {
                return null;
            }

            AuthToken::query()
                ->where('user_id', $user->id)
                ->where('type', AuthToken::TYPE_PASSWORD_RESET)
                ->whereNull('used_at')
                ->update(['used_at' => now()]);

            return AuthToken::query()->create([
                'user_id' => $user->id,
                'type' => AuthToken::TYPE_PASSWORD_RESET,
                'token_hash' => $tokenHash,
                'expires_at' => now()->addMinutes($ttlMinutes),
                'created_at' => now(),
            ]);
        });

        if ($authToken === null) {
            return null;
        }

        $resetUrl = route('password.reset', [
            'token' => $plainToken,
            'email' => $user->email,
        ]);

        try {
            $this->emailPort->send(new EmailMessage(
                to: $user->email,
                template: 'auth.password_reset',
                data: [
                    'subject' => 'Reset Kata Sandi — Mecca Store',
                    'name' => $user->name,
                    'resetUrl' => $resetUrl,
                    'expiresInMinutes' => $ttlMinutes,
                ],
                idempotencyKey: 'password-reset:'.$authToken->id,
            ));
        } catch (Throwable) {
            // Do not expose provider failures or log reset URLs and credentials.
            Log::warning('Password reset email delivery failed.');

            return null;
        }

        $this->auditLog->record(
            actorId: $user->id,
            actorRole: $user->role->value,
            action: 'auth.password_reset_requested',
            objectType: 'user',
            objectId: (string) $user->id,
            after: ['expires_in_minutes' => $ttlMinutes],
            ipAddress: $ipAddress,
        );

        return $plainToken;
    }
}

<?php

namespace App\Modules\Identity\Actions;

use App\Models\User;
use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Identity\Domain\Enums\UserStatus;
use Illuminate\Http\Request;

/**
 * Login passkey memakai aturan status akun yang sama dengan login password (SEC-01, AC-1.3).
 *
 * Fortify memverifikasi tanda tangan WebAuthn lalu menanyakan callback
 * `Passkeys::authorizeLoginUsing` sebelum `login()`. Tanpa callback ini akun
 * nonaktif (termasuk akun yang dianonimkan) atau sedang terkunci tetap bisa masuk.
 */
final class AuthorizePasskeyLogin
{
    public function __construct(private readonly AuditLog $auditLog) {}

    public function __invoke(Request $request, User $user): bool
    {
        if ($user->canAuthenticate()) {
            return true;
        }

        $this->auditLog->record(
            actorId: $user->id,
            actorRole: $user->role->value,
            action: 'auth.login_blocked',
            objectType: 'user',
            objectId: (string) $user->id,
            reason: $user->status === UserStatus::Inactive ? 'account_inactive' : 'account_locked',
            ipAddress: $request->ip(),
        );

        return false;
    }
}

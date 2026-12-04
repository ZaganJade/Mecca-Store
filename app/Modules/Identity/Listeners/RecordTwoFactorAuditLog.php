<?php

namespace App\Modules\Identity\Listeners;

use App\Modules\Administration\Contracts\AuditLog;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Laravel\Fortify\Events\TwoFactorAuthenticationDisabled;

final class RecordTwoFactorAuditLog
{
    public function __construct(
        private readonly AuditLog $auditLog,
    ) {}

    public function handle(TwoFactorAuthenticationConfirmed|TwoFactorAuthenticationDisabled $event): void
    {
        $user = $event->user;

        $action = $event instanceof TwoFactorAuthenticationConfirmed
            ? 'auth.totp_confirmed'
            : 'auth.totp_disabled';

        $this->auditLog->record(
            actorId: $user->id,
            actorRole: $user->role->value,
            action: $action,
            objectType: 'user',
            objectId: (string) $user->id,
            ipAddress: request()->ip(),
        );
    }
}

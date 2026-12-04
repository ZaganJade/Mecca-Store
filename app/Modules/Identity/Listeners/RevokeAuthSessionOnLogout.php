<?php

namespace App\Modules\Identity\Listeners;

use App\Models\User;
use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Identity\Domain\Models\AuthSession;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Session;

final class RevokeAuthSessionOnLogout
{
    public function __construct(
        private readonly AuditLog $auditLog,
    ) {}

    public function handle(Logout $event): void
    {
        if (! $event->user instanceof User) {
            return;
        }

        $sessionId = Session::getId();

        if ($sessionId === '') {
            return;
        }

        AuthSession::query()
            ->where('user_id', $event->user->id)
            ->where('session_id', $sessionId)
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);

        $this->auditLog->record(
            actorId: $event->user->id,
            actorRole: $event->user->role->value,
            action: 'auth.logged_out',
            objectType: 'user',
            objectId: (string) $event->user->id,
            ipAddress: request()->ip(),
        );
    }
}

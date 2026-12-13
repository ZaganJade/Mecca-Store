<?php

namespace App\Modules\Identity\Http\Responses;

use App\Models\User;
use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Identity\Actions\RecordAuthSessionAction;
use Illuminate\Http\JsonResponse;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse as TwoFactorLoginResponseContract;
use Symfony\Component\HttpFoundation\Response;

final class TwoFactorLoginResponse implements TwoFactorLoginResponseContract
{
    public function __construct(
        private readonly RecordAuthSessionAction $recordAuthSession,
        private readonly AuditLog $auditLog,
    ) {}

    public function toResponse($request): Response
    {
        /** @var User $user */
        $user = $request->user();

        $session = $this->recordAuthSession->execute($user, $request);

        $this->auditLog->record(
            actorId: $user->id,
            actorRole: $user->role->value,
            action: 'auth.logged_in',
            objectType: 'auth_session',
            objectId: $session->id,
            after: ['two_factor' => true],
            ipAddress: $request->ip(),
        );

        // Halaman yang diminta sebelum login (mis. /orders) didahulukan; tanpa itu, landing peran (AC-1.4).
        $redirect = redirect()->intended($user->role->defaultRedirectRoute());

        return $request->wantsJson()
            ? new JsonResponse(['redirect' => $redirect->getTargetUrl()], 200)
            : $redirect;
    }
}

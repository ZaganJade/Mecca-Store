<?php

namespace App\Modules\Identity\Http\Responses;

use App\Models\User;
use App\Modules\Identity\Actions\RecordAuthSessionAction;
use Illuminate\Http\JsonResponse;
use Laravel\Fortify\Contracts\RegisterResponse as RegisterResponseContract;
use Symfony\Component\HttpFoundation\Response;

final class RegisterResponse implements RegisterResponseContract
{
    public function __construct(
        private readonly RecordAuthSessionAction $recordAuthSession,
    ) {}

    public function toResponse($request): Response
    {
        /** @var User $user */
        $user = $request->user();

        $request->session()->regenerate();
        $this->recordAuthSession->execute($user, $request);

        $target = $user->role->defaultRedirectRoute();

        return $request->wantsJson()
            ? new JsonResponse(['redirect' => $target], 201)
            : redirect($target);
    }
}

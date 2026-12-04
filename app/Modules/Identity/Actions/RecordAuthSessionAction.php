<?php

namespace App\Modules\Identity\Actions;

use App\Models\User;
use App\Modules\Identity\Domain\Models\AuthSession;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

final class RecordAuthSessionAction
{
    public function execute(User $user, Request $request): AuthSession
    {
        $now = now();

        return AuthSession::create([
            'user_id' => $user->id,
            'session_id' => $request->session()->getId(),
            'ip_address_masked' => $this->maskIp($request->ip()),
            'user_agent' => Str::limit((string) $request->userAgent(), 500, ''),
            'logged_in_at' => $now,
            'last_active_at' => $now,
        ]);
    }

    private function maskIp(?string $ip): ?string
    {
        if ($ip === null || $ip === '') {
            return null;
        }

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $parts = explode('.', $ip);
            $parts[3] = 'xxx';

            return implode('.', $parts);
        }

        return Str::mask($ip, '*', -6);
    }
}

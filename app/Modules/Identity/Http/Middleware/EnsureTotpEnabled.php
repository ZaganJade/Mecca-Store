<?php

namespace App\Modules\Identity\Http\Middleware;

use App\Models\User;
use App\Modules\Identity\Actions\RecordAuthSessionAction;
use App\Modules\Identity\Domain\Enums\UserStatus;
use App\Modules\Identity\Domain\Models\AuthSession;
use App\Modules\Identity\Domain\TotpPolicy;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

final class EnsureTotpEnabled
{
    /**
     * Rute yang tetap diizinkan saat pengguna wajib TOTP belum selesai aktivasi 2FA.
     *
     * @var list<string>
     */
    private const ALLOWED_SETUP_ROUTES = [
        'security.edit',
        'password.confirm',
        'password.confirm.store',
        'password.confirmation',
        'two-factor.enable',
        'two-factor.confirm',
        'two-factor.qr-code',
        'two-factor.secret-key',
        'two-factor.recovery-codes',
        'two-factor.regenerate-recovery-codes',
        'logout',
        'verification.notice',
        'verification.verify',
        'verification.send',
    ];

    public function __construct(
        private readonly TotpPolicy $totpPolicy,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return $next($request);
        }

        // SEC-02: sesi dicabut (logout/reset/perubahan role), akun dinonaktifkan, atau melewati
        // absolute timeout. Waktu login dibaca dari session, bukan dari ada/tidaknya baris
        // auth_sessions: login via remember-me atau passkey tidak punya baris, tetapi tetap
        // kedaluwarsa (fail-closed). Idle timeout ditangani SESSION_LIFETIME.
        $session = $request->session();
        $authSession = AuthSession::query()
            ->where('user_id', $user->id)
            ->where('session_id', $session->getId())
            ->latest('logged_in_at')
            ->first();

        $loggedInAt = $session->get(RecordAuthSessionAction::LOGGED_IN_AT);
        if (! is_int($loggedInAt)) {
            $loggedInAt = $authSession?->logged_in_at->getTimestamp() ?? now()->getTimestamp();
            $session->put(RecordAuthSessionAction::LOGGED_IN_AT, $loggedInAt);
        }
        $absoluteExpired = $loggedInAt < now()->subMinutes(config()->integer('session.absolute_lifetime', 720))->getTimestamp();
        if ($absoluteExpired && $authSession !== null && $authSession->revoked_at === null) {
            $authSession->forceFill(['revoked_at' => now()])->save();
        }

        // Status nonaktif saja; kunci login sementara (locked) bisa dipicu penyerang dari luar.
        if ($absoluteExpired || $authSession?->revoked_at !== null || $user->status === UserStatus::Inactive) {
            // logout() juga mengganti remember_token, jadi cookie "Ingat saya" ikut batal.
            Auth::logout();
            $session->invalidate();
            $session->regenerateToken();

            return $request->expectsJson()
                ? response()->json(['message' => 'Unauthenticated.'], 401)
                : redirect()->route('login');
        }

        if (! $this->totpPolicy->isRequiredFor($user)) {
            return $next($request);
        }

        if ($request->routeIs('two-factor.disable')) {
            if ($request->expectsJson() && ! $request->header('X-Inertia')) {
                return response()->json([
                    'message' => 'TOTP wajib aktif untuk peran Anda dan tidak dapat dinonaktifkan.',
                ], 403);
            }

            return redirect()
                ->route('security.edit')
                ->withErrors([
                    'two_factor' => 'TOTP wajib aktif untuk peran Anda dan tidak dapat dinonaktifkan.',
                ]);
        }

        if (! $this->totpPolicy->needsSetup($user)) {
            return $next($request);
        }

        if ($request->routeIs(self::ALLOWED_SETUP_ROUTES)) {
            return $next($request);
        }

        if ($request->expectsJson() && ! $request->header('X-Inertia')) {
            return response()->json([
                'message' => 'Aktivasi TOTP wajib untuk peran Anda sebelum mengakses sistem.',
            ], 403);
        }

        return redirect()
            ->route('security.edit')
            ->with('status', 'Aktivasi autentikasi dua faktor (TOTP) wajib untuk peran Anda sebelum mengakses sistem.');
    }
}

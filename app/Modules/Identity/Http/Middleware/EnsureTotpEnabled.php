<?php

namespace App\Modules\Identity\Http\Middleware;

use App\Models\User;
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

        // Sesi dicabut (logout/reset/perubahan role) atau melewati absolute timeout (SEC-02).
        // Idle timeout ditangani SESSION_LIFETIME.
        $authSession = AuthSession::query()
            ->where('user_id', $user->id)
            ->where('session_id', $request->session()->getId())
            ->latest('logged_in_at')
            ->first();
        $absoluteExpired = $authSession !== null && $authSession->revoked_at === null
            && $authSession->logged_in_at->lt(now()->subMinutes(config()->integer('session.absolute_lifetime', 720)));
        if ($absoluteExpired) {
            $authSession->forceFill(['revoked_at' => now()])->save();
        }

        if ($authSession?->revoked_at !== null) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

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

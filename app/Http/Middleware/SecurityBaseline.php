<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Header keamanan + correlation id untuk semua respons (SEC-04, SEC-05, SEC-13).
 *
 * HSTS hanya di production lewat HTTPS. Correlation id tanpa PII: UUID dari
 * proxy dipakai ulang, selain itu dibuat baru.
 *
 * ponytail: belum ada Content-Security-Policy; butuh nonce untuk script Vite/Inertia.
 */
final class SecurityBaseline
{
    public function handle(Request $request, Closure $next): Response
    {
        $incoming = (string) $request->headers->get('X-Request-Id');
        $requestId = Str::isUuid($incoming) ? strtolower($incoming) : (string) Str::uuid();
        Log::shareContext(['request_id' => $requestId]);

        $response = $next($request);

        $response->headers->set('X-Request-Id', $requestId);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        if (app()->isProduction() && $request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}

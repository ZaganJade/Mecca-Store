<?php

namespace App\Modules\Promotion\Http\Middleware;

use App\Modules\Promotion\Domain\CampaignAttribution;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class CaptureCampaignAttribution
{
    public const SESSION_KEY = 'promotion.attribution';

    public function handle(Request $request, Closure $next): Response
    {
        // Bukan input POST checkout, webhook, atau halaman internal.
        if ($request->isMethod('GET') && ! $request->is('admin/*', 'webhooks/*')) {
            $data = [];

            foreach (['source' => 'utm_source', 'medium' => 'utm_medium', 'campaign' => 'utm_campaign', 'referral' => 'referral'] as $key => $parameter) {
                $raw = $request->query($parameter);
                $clean = CampaignAttribution::clean($raw);
                if ($raw !== null && $clean === null) {
                    return $next($request);
                }
                $data[$key] = $clean;
            }

            // Navigasi tanpa parameter tidak menghapus atribusi sesi. Parameter tidak
            // valid juga tidak menggantikan sumber valid sebelumnya.
            if (array_filter($data) !== []) {
                $request->session()->put(self::SESSION_KEY, $data);
            }
        }

        return $next($request);
    }
}

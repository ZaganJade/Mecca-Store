<?php

namespace App\Http\Middleware;

use App\Modules\Administration\Domain\ContentPage;
use App\Modules\Identity\Infrastructure\IdentityGates;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
                'can' => IdentityGates::abilitiesFor($request->user()),
            ],
            // Tautan konten toko untuk footer storefront (DAT-38).
            'contentPages' => fn (): array => ContentPage::query()->published()->get(['slug', 'title'])
                ->map(fn (ContentPage $page): array => ['slug' => $page->slug, 'title' => $page->title])->all(),
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            'flash' => [
                'status' => function () use ($request): ?string {
                    $status = $request->session()->get('status');

                    return is_string($status) ? $status : null;
                },
                // Pesan `->with('success'|'warning', ...)` dari controller; ditampilkan sebagai toast global.
                'success' => fn (): ?string => is_string($value = $request->session()->get('success')) ? $value : null,
                'warning' => fn (): ?string => is_string($value = $request->session()->get('warning')) ? $value : null,
            ],
        ];
    }
}

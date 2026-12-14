<?php

namespace App\Modules\Administration\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Administration\Domain\ContentPage;
use App\Support\JakartaTime;
use Inertia\Inertia;
use Inertia\Response;

/** Halaman konten publik toko (ARC-01, DAT-38). */
final class ContentPageController extends Controller
{
    public function show(string $slug): Response
    {
        $page = ContentPage::query()->where('slug', $slug)->where('is_published', true)->firstOrFail();

        return Inertia::render('storefront/content/show', [
            'page' => [
                'title' => $page->title,
                'body' => $page->body,
                'updated_at_display' => JakartaTime::format($page->updated_at, 'd M Y'),
            ],
        ]);
    }
}

<?php

namespace App\Modules\Administration\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Administration\Domain\ContentPage;
use App\Support\JakartaTime;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Owner mengelola konten toko: profil dan kebijakan (FR-042, AKS-10, DAT-38).
 */
final class ContentPageController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/administration/content', [
            'pages' => ContentPage::query()->orderBy('sort_order')->orderBy('id')->get()
                ->map(fn (ContentPage $page): array => [
                    'id' => $page->id,
                    'slug' => $page->slug,
                    'title' => $page->title,
                    'body' => $page->body,
                    'is_published' => $page->is_published,
                    'sort_order' => $page->sort_order,
                    'updated_at_display' => JakartaTime::format($page->updated_at),
                ])->values()->all(),
        ]);
    }

    public function store(Request $request, AuditLog $auditLog): RedirectResponse
    {
        $data = $this->validated($request);
        $data['slug'] = $request->validate(['slug' => ['required', 'string', 'max:80', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('content_pages', 'slug')]])['slug'];

        $this->save(new ContentPage, $data, $request, $auditLog);

        return back()->with('success', 'Halaman konten dibuat.');
    }

    public function update(Request $request, ContentPage $contentPage, AuditLog $auditLog): RedirectResponse
    {
        $this->save($contentPage, $this->validated($request), $request, $auditLog);

        return back()->with('success', 'Halaman konten diperbarui.');
    }

    /**
     * @return array{title: string, body: string, is_published: bool, sort_order: int}
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'body' => ['required', 'string', 'max:20000'],
            'is_published' => ['required', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:999'],
        ]);

        return [
            'title' => trim((string) $data['title']),
            'body' => trim((string) $data['body']),
            'is_published' => (bool) $data['is_published'],
            'sort_order' => (int) $data['sort_order'],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function save(ContentPage $page, array $data, Request $request, AuditLog $auditLog): void
    {
        /** @var User $owner */
        $owner = $request->user();

        DB::transaction(function () use ($page, $data, $owner, $request, $auditLog): void {
            $before = $page->exists ? $page->only(['title', 'is_published', 'sort_order']) : null;
            $page->fill([...$data, 'updated_by' => $owner->id])->save();

            $auditLog->record(
                actorId: $owner->id,
                actorRole: $owner->role->value,
                action: $before === null ? 'content.page_created' : 'content.page_updated',
                objectType: 'content_page',
                objectId: $page->slug,
                before: $before,
                after: $page->only(['title', 'is_published', 'sort_order']),
                ipAddress: $request->ip(),
            );
        });
    }
}

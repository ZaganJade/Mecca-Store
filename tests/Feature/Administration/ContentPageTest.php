<?php

use App\Models\User;
use App\Modules\Administration\Domain\ActivityLog;
use App\Modules\Administration\Domain\ContentPage;
use Database\Seeders\ContentPageSeeder;
use Inertia\Testing\AssertableInertia as Assert;

// DAT-38 / FR-042 / AKS-10 — konten toko dikelola owner, tampil publik bila dipublikasikan.

it('shows published content pages publicly and shares footer links', function () {
    $this->seed(ContentPageSeeder::class);

    $this->get(route('content.show', 'kebijakan-retur'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('storefront/content/show')
            ->where('page.title', 'Kebijakan Retur')
            ->has('contentPages', 4)
        );
});

it('hides unpublished pages', function () {
    ContentPage::query()->create(['slug' => 'draf', 'title' => 'Draf', 'body' => 'Belum siap', 'is_published' => false]);

    $this->get(route('content.show', 'draf'))->assertNotFound();
});

it('lets the owner create and update pages with an activity log', function () {
    $owner = User::factory()->owner()->create();

    $this->actingAs($owner)
        ->post(route('admin.content.store'), [
            'slug' => 'cara-pemesanan',
            'title' => 'Cara Pemesanan',
            'body' => "Pilih produk.\n\nCheckout.",
            'is_published' => true,
            'sort_order' => 5,
        ])
        ->assertSessionHasNoErrors();

    $page = ContentPage::query()->where('slug', 'cara-pemesanan')->sole();

    $this->actingAs($owner)
        ->put(route('admin.content.update', $page), [
            'title' => 'Cara Pesan',
            'body' => 'Isi baru',
            'is_published' => false,
            'sort_order' => 5,
        ])
        ->assertSessionHasNoErrors();

    expect($page->refresh()->title)->toBe('Cara Pesan')
        ->and($page->is_published)->toBeFalse()
        ->and($page->updated_by)->toBe($owner->id)
        ->and(ActivityLog::query()->orderBy('id')->pluck('action')->all())->toBe(['content.page_created', 'content.page_updated']);

    $this->actingAs($owner)
        ->post(route('admin.content.store'), ['slug' => 'Bukan Slug!', 'title' => 'X', 'body' => 'Y', 'is_published' => true, 'sort_order' => 0])
        ->assertSessionHasErrors('slug');
});

it('denies admins from editing store content', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.content.index'))
        ->assertForbidden();
});

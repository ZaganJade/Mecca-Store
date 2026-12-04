<?php

use App\Models\User;
use App\Modules\Catalog\Domain\CatalogStatus;
use App\Modules\Catalog\Domain\Category;
use Inertia\Testing\AssertableInertia as Assert;

// Story 2.1 — Admin Kelola Kategori dan Produk (AC-2.8a)

it('redirects guests from the category admin page', function () {
    $this->get(route('admin.categories.index'))->assertRedirect(route('login'));
});

<<<<<<< HEAD
it('renders the category list for an authenticated user', function () {
    $user = User::factory()->create();
=======
it('renders the category list for an admin', function () {
    $user = User::factory()->admin()->create();
>>>>>>> origin/main
    Category::factory()->count(2)->create();

    $this->actingAs($user)
        ->get(route('admin.categories.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/catalog/categories/index')
            ->has('categories', 2)
        );
});

it('creates a category with server-side defaults', function () {
<<<<<<< HEAD
    $user = User::factory()->create();
=======
    $user = User::factory()->admin()->create();
>>>>>>> origin/main

    $this->actingAs($user)
        ->post(route('admin.categories.store'), [
            'name' => 'Atasan Wanita',
            'status' => 'active',
            'sort_order' => 3,
        ])
        ->assertRedirect(route('admin.categories.index'));

    $this->assertDatabaseHas('categories', [
        'name' => 'Atasan Wanita',
        'slug' => 'atasan-wanita',
        'status' => 'active',
        'sort_order' => 3,
    ]);
<<<<<<< HEAD
});

it('validates category input on the server', function () {
    $user = User::factory()->create();
=======

    $category = Category::query()->sole();
    $this->assertDatabaseHas('activity_logs', [
        'actor_id' => $user->id,
        'actor_role' => 'admin',
        'action' => 'catalog.category.created',
        'object_type' => 'category',
        'object_id' => (string) $category->id,
        'before_state' => null,
    ]);
});

it('validates category input on the server', function () {
    $user = User::factory()->admin()->create();
>>>>>>> origin/main
    Category::factory()->create(['name' => 'Atasan Wanita']);

    $this->actingAs($user)
        ->post(route('admin.categories.store'), [
            'name' => 'Atasan Wanita',
            'status' => 'archived',
        ])
        ->assertSessionHasErrors(['name', 'status']);

    $this->assertDatabaseCount('categories', 1);
});

it('updates a category without changing its public slug', function () {
<<<<<<< HEAD
    $user = User::factory()->create();
=======
    $user = User::factory()->admin()->create();
>>>>>>> origin/main
    $category = Category::factory()->create();
    $slug = $category->slug;

    $this->actingAs($user)
        ->put(route('admin.categories.update', $category), [
            'name' => 'Bawahan',
            'status' => 'inactive',
            'sort_order' => 5,
        ])
        ->assertRedirect(route('admin.categories.index'));

    $category->refresh();

    expect($category->name)->toBe('Bawahan')
        ->and($category->status)->toBe(CatalogStatus::Inactive)
        ->and($category->sort_order)->toBe(5)
        ->and($category->slug)->toBe($slug);
<<<<<<< HEAD
});

it('deactivates instead of deleting a category', function () {
    $user = User::factory()->create();
=======
    $this->assertDatabaseHas('activity_logs', [
        'actor_id' => $user->id,
        'action' => 'catalog.category.updated',
        'object_id' => (string) $category->id,
    ]);
});

it('deactivates instead of deleting a category', function () {
    $user = User::factory()->admin()->create();
>>>>>>> origin/main
    $category = Category::factory()->create();

    $this->actingAs($user)
        ->patch(route('admin.categories.deactivate', $category))
        ->assertRedirect();

    expect($category->refresh()->status)->toBe(CatalogStatus::Inactive);
    $this->assertDatabaseHas('categories', ['id' => $category->id]);
<<<<<<< HEAD
});
=======
    $this->assertDatabaseHas('activity_logs', [
        'actor_id' => $user->id,
        'action' => 'catalog.category.deactivated',
        'object_id' => (string) $category->id,
    ]);
});

it('denies shoppers access to categories in the catalog administration', function (string $role) {
    $user = $role === 'agent' ? User::factory()->agent()->create() : User::factory()->create();

    $this->actingAs($user)->get(route('admin.categories.index'))->assertForbidden();
    $this->post(route('admin.categories.store'), ['name' => 'Private category'])->assertForbidden();

    $this->assertDatabaseCount('categories', 0);
    $this->assertDatabaseCount('activity_logs', 0);
})->with(['customer', 'agent']);
>>>>>>> origin/main

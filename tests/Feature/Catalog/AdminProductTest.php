<?php

use App\Models\User;
<<<<<<< HEAD
use App\Modules\Catalog\Domain\CatalogStatus;
use App\Modules\Catalog\Domain\Category;
use App\Modules\Catalog\Domain\Product;
=======
use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Catalog\Domain\CatalogStatus;
use App\Modules\Catalog\Domain\Category;
use App\Modules\Catalog\Domain\Product;
use Illuminate\Support\Facades\DB;
>>>>>>> origin/main
use Inertia\Testing\AssertableInertia as Assert;

// Story 2.1 — Admin Kelola Kategori dan Produk (AC-2.8a)

it('renders the product list with its category', function () {
<<<<<<< HEAD
    $user = User::factory()->create();
=======
    $user = User::factory()->admin()->create();
>>>>>>> origin/main
    $product = Product::factory()->create();

    $this->actingAs($user)
        ->get(route('admin.products.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/catalog/products/index')
            ->has('products', 1)
            ->where('products.0.category_name', $product->category->name)
        );
});

it('renders the product form with category options', function () {
<<<<<<< HEAD
    $user = User::factory()->create();
=======
    $user = User::factory()->admin()->create();
>>>>>>> origin/main
    Category::factory()->count(2)->create();

    $this->actingAs($user)
        ->get(route('admin.products.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/catalog/products/form')
            ->where('product', null)
            ->has('categories', 2)
        );
});

it('creates a product under a category', function () {
<<<<<<< HEAD
    $user = User::factory()->create();
=======
    $user = User::factory()->admin()->create();
>>>>>>> origin/main
    $category = Category::factory()->create();

    $this->actingAs($user)
        ->post(route('admin.products.store'), [
            'category_id' => $category->id,
            'name' => 'Kemeja Linen',
            'description' => 'Kemeja bahan linen.',
            'status' => 'active',
        ])
        ->assertRedirect(route('admin.products.index'));

    $this->assertDatabaseHas('products', [
        'category_id' => $category->id,
        'name' => 'Kemeja Linen',
        'slug' => 'kemeja-linen',
        'status' => 'active',
    ]);
<<<<<<< HEAD
});

it('validates product input on the server', function () {
    $user = User::factory()->create();
=======

    $product = Product::query()->sole();
    $this->assertDatabaseHas('activity_logs', [
        'actor_id' => $user->id,
        'actor_role' => 'admin',
        'action' => 'catalog.product.created',
        'object_type' => 'product',
        'object_id' => (string) $product->id,
        'before_state' => null,
    ]);
});

it('validates product input on the server', function () {
    $user = User::factory()->admin()->create();
>>>>>>> origin/main

    $this->actingAs($user)
        ->post(route('admin.products.store'), [
            'category_id' => 999,
            'name' => '',
            'status' => 'draft',
        ])
        ->assertSessionHasErrors(['category_id', 'name', 'status']);

    $this->assertDatabaseCount('products', 0);
});

it('updates a product and preserves its slug', function () {
<<<<<<< HEAD
    $user = User::factory()->create();
    $product = Product::factory()->create();
    $slug = $product->slug;
=======
    $user = User::factory()->admin()->create();
    $product = Product::factory()->create();
    $slug = $product->slug;
    $previousCategory = $product->category_id;
>>>>>>> origin/main
    $category = Category::factory()->create();

    $this->actingAs($user)
        ->put(route('admin.products.update', $product), [
            'category_id' => $category->id,
            'name' => 'Kemeja Linen Panjang',
            'description' => null,
            'status' => 'inactive',
        ])
        ->assertRedirect(route('admin.products.index'));

    $product->refresh();

    expect($product->name)->toBe('Kemeja Linen Panjang')
        ->and($product->category_id)->toBe($category->id)
        ->and($product->status)->toBe(CatalogStatus::Inactive)
        ->and($product->slug)->toBe($slug);
<<<<<<< HEAD
});

it('deactivates instead of deleting a product', function () {
    $user = User::factory()->create();
=======

    $entry = DB::table('activity_logs')
        ->where('action', 'catalog.product.updated')
        ->where('object_id', (string) $product->id)
        ->sole();
    expect(json_decode($entry->before_state, true)['category_id'])->toBe($previousCategory)
        ->and(json_decode($entry->after_state, true)['category_id'])->toBe($category->id)
        ->and($entry->actor_id)->toBe($user->id);
});

it('deactivates instead of deleting a product', function () {
    $user = User::factory()->admin()->create();
>>>>>>> origin/main
    $product = Product::factory()->create();

    $this->actingAs($user)
        ->patch(route('admin.products.deactivate', $product))
        ->assertRedirect();

    expect($product->refresh()->status)->toBe(CatalogStatus::Inactive);
    $this->assertDatabaseHas('products', ['id' => $product->id]);
<<<<<<< HEAD
=======
    $this->assertDatabaseHas('activity_logs', [
        'actor_id' => $user->id,
        'action' => 'catalog.product.deactivated',
        'object_id' => (string) $product->id,
    ]);
});

it('denies shoppers access to products in the catalog administration', function (string $role) {
    $user = $role === 'agent' ? User::factory()->agent()->create() : User::factory()->create();
    $product = Product::factory()->create();

    $this->actingAs($user)->get(route('admin.products.index'))->assertForbidden();
    $this->patch(route('admin.products.deactivate', $product))->assertForbidden();

    expect($product->refresh()->status)->toBe(CatalogStatus::Active);
    $this->assertDatabaseCount('activity_logs', 0);
})->with(['customer', 'agent']);

it('rolls back a new product when its activity log cannot be persisted', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create();
    $this->mock(AuditLog::class)->shouldReceive('record')->once()->andThrow(new RuntimeException('Audit storage unavailable.'));

    $this->withoutExceptionHandling()->actingAs($admin);

    expect(fn () => $this->post(route('admin.products.store'), [
        'category_id' => $category->id,
        'name' => 'Kemeja Linen',
        'status' => 'active',
    ]))->toThrow(RuntimeException::class, 'Audit storage unavailable.');

    $this->assertDatabaseCount('products', 0);
>>>>>>> origin/main
});

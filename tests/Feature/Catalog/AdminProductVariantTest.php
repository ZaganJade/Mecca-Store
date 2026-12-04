<?php

use App\Models\User;
use App\Modules\Catalog\Domain\CatalogStatus;
use App\Modules\Catalog\Domain\Product;
use App\Modules\Catalog\Domain\ProductMedia;
use App\Modules\Catalog\Domain\ProductVariant;
use Inertia\Testing\AssertableInertia as Assert;

// Story 2.2 — Admin SKU Varian dan Media (AC-2.8)

it('renders the product variant and media manager', function () {
<<<<<<< HEAD
    $user = User::factory()->create();
=======
    $user = User::factory()->admin()->create();
>>>>>>> origin/main
    $product = Product::factory()->create();
    ProductVariant::factory()->for($product)->create();
    ProductMedia::factory()->for($product)->create();

    $this->actingAs($user)
        ->get(route('admin.products.manage', $product))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/catalog/products/manage')
            ->has('variants', 1)
            ->has('media', 1)
        );
});

it('creates a variant with a normalized unique SKU', function () {
<<<<<<< HEAD
    $user = User::factory()->create();
=======
    $user = User::factory()->admin()->create();
>>>>>>> origin/main
    $product = Product::factory()->create();

    $this->actingAs($user)
        ->post(route('admin.variants.store', $product), [
            'sku' => ' mck-001-blk ',
            'size' => 'M',
            'color' => 'Hitam',
            'weight_gram' => 250,
            'price_retail' => 129000,
            'status' => 'active',
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('product_variants', [
        'product_id' => $product->id,
        'sku' => 'MCK-001-BLK',
        'weight_gram' => 250,
        'price_retail' => 129000,
    ]);
});

it('rejects duplicate SKU and invalid variant values', function () {
<<<<<<< HEAD
    $user = User::factory()->create();
=======
    $user = User::factory()->admin()->create();
>>>>>>> origin/main
    $product = Product::factory()->create();
    ProductVariant::factory()->create(['sku' => 'MCK-DUP-01']);

    $this->actingAs($user)
        ->post(route('admin.variants.store', $product), [
            'sku' => 'mck-dup-01',
            'weight_gram' => 0,
            'price_retail' => -1,
            'status' => 'active',
        ])
        ->assertSessionHasErrors(['sku', 'weight_gram', 'price_retail']);
});

it('updates a variant', function () {
<<<<<<< HEAD
    $user = User::factory()->create();
=======
    $user = User::factory()->admin()->create();
>>>>>>> origin/main
    $variant = ProductVariant::factory()->create();

    $this->actingAs($user)
        ->put(route('admin.variants.update', [$variant->product, $variant]), [
            'sku' => 'MCK-NEW-99',
            'size' => 'L',
            'color' => 'Maroon',
            'weight_gram' => 300,
            'price_retail' => 150000,
            'status' => 'inactive',
        ])
        ->assertRedirect();

    $variant->refresh();

    expect($variant->sku)->toBe('MCK-NEW-99')
        ->and($variant->weight_gram)->toBe(300)
        ->and($variant->status)->toBe(CatalogStatus::Inactive);
});

it('deactivates a variant instead of deleting it', function () {
<<<<<<< HEAD
    $user = User::factory()->create();
=======
    $user = User::factory()->admin()->create();
>>>>>>> origin/main
    $variant = ProductVariant::factory()->create();

    $this->actingAs($user)
        ->patch(route('admin.variants.deactivate', [$variant->product, $variant]))
        ->assertRedirect();

    expect($variant->refresh()->status)->toBe(CatalogStatus::Inactive);
    $this->assertDatabaseHas('product_variants', ['id' => $variant->id]);
});

it('rejects managing a variant through another product', function () {
<<<<<<< HEAD
    $user = User::factory()->create();
=======
    $user = User::factory()->admin()->create();
>>>>>>> origin/main
    $variant = ProductVariant::factory()->create();
    $other = Product::factory()->create();

    $this->actingAs($user)
        ->patch(route('admin.variants.deactivate', [$other, $variant]))
        ->assertNotFound();
});

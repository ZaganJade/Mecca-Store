<?php

use App\Modules\Catalog\Domain\Category;
use App\Modules\Catalog\Domain\Product;
use App\Modules\Catalog\Domain\ProductVariant;
use Inertia\Testing\AssertableInertia as Assert;

// FR-007 / UC-002 — filter atribut (ukuran, warna) dan rentang harga, kriteria dipertahankan selama sesi.

beforeEach(function () {
    $category = Category::factory()->create(['slug' => 'dress']);

    $this->tunik = Product::factory()->for($category)->create(['name' => 'Tunik Linen']);
    ProductVariant::factory()->for($this->tunik)->create(['size' => 'M', 'color' => 'Maroon', 'price_retail' => 150_000]);
    ProductVariant::factory()->for($this->tunik)->create(['size' => 'L', 'color' => 'Hitam', 'price_retail' => 160_000]);

    $this->gamis = Product::factory()->for($category)->create(['name' => 'Gamis Satin']);
    ProductVariant::factory()->for($this->gamis)->create(['size' => 'L', 'color' => 'Maroon', 'price_retail' => 320_000]);
    ProductVariant::factory()->inactive()->for($this->gamis)->create(['size' => 'XXL', 'color' => 'Ungu', 'price_retail' => 90_000]);
});

it('filters by size and color on the same active SKU', function () {
    $this->get(route('catalog.index', ['size' => 'L', 'color' => 'Maroon']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('storefront/catalog/index')
            ->has('products', 1)
            ->where('products.0.name', 'Gamis Satin')
            ->where('filters.size', 'L')
            ->where('filters.color', 'Maroon')
        );

    // Tunik punya L (Hitam) dan Maroon (M), tapi tidak dalam satu SKU.
    $this->get(route('catalog.index', ['size' => 'M', 'color' => 'Hitam']))
        ->assertInertia(fn (Assert $page) => $page->has('products', 0));
});

it('filters by price range and ignores inactive SKUs', function () {
    $this->get(route('catalog.index', ['min_price' => 100_000, 'max_price' => 200_000]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('products', 1)
            ->where('products.0.name', 'Tunik Linen')
        );

    // SKU XXL Rp90.000 nonaktif: tidak boleh membuat Gamis muncul.
    $this->get(route('catalog.index', ['max_price' => 100_000]))
        ->assertInertia(fn (Assert $page) => $page->has('products', 0));
});

it('offers attribute options only from active SKUs', function () {
    $this->get(route('catalog.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('attribute_options.sizes', ['L', 'M'])
            ->where('attribute_options.colors', ['Hitam', 'Maroon'])
        );
});

it('rejects a max price below the min price', function () {
    $this->get(route('catalog.index', ['min_price' => 200_000, 'max_price' => 100_000]))
        ->assertSessionHasErrors('max_price');
});

it('keeps the search criteria during the session until reset', function () {
    $this->get(route('catalog.index', ['color' => 'Maroon', 'sort' => 'price_asc']))
        ->assertInertia(fn (Assert $page) => $page->where('saved_criteria', null));

    $this->get(route('catalog.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('products', 2)
            ->where('saved_criteria', ['sort' => 'price_asc', 'color' => 'Maroon'])
        );

    $this->get(route('catalog.index', ['reset' => 1]))->assertOk();

    $this->get(route('catalog.index'))
        ->assertInertia(fn (Assert $page) => $page->where('saved_criteria', null));
});

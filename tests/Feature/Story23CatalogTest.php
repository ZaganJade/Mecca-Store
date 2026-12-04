<?php

use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

// Story 2.3 — Katalog Publik: Daftar, Cari, Filter (AC-2.1, AC-2.2, AC-2.3, AC-2.7)

/**
 * @return array<string, mixed>
 */
function story23CatalogProps(TestResponse $response): array
{
    /** @var array{props: array<string, mixed>} $page */
    $page = $response->viewData('page');

    return $page['props'];
}

it('AC-2.1 menampilkan kategori dan produk aktif dengan pagination', function () {
    $response = $this->get('/catalog');

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('storefront/catalog/index')
        ->has('categories', 4)
        ->has('products', 12)
        ->where('pagination.current_page', 1)
        ->where('pagination.last_page', 2)
        ->where('pagination.per_page', 12)
        ->where('pagination.total', 14)
        ->where('filters.sort', 'newest')
        ->has('sort_options', 5)
    );

    $props = story23CatalogProps($response);

    expect($props['categories'][0])->toMatchArray([
        'name' => 'Dress',
        'slug' => 'dress',
        'products_count' => 4,
    ]);
    expect($props['products'][0])->toHaveKeys(['id', 'name', 'slug', 'price']);
    expect($props['products'][0]['price'])->toBeInt();
});

it('AC-2.1 menerapkan pencarian kata kunci pada produk aktif', function () {
    $this->get('/catalog?q=batik')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('products', 1)
            ->where('products.0.slug', 'dress-batik-parang')
            ->where('filters.q', 'batik')
            ->where('pagination.total', 1)
        );
});

it('AC-2.1 menerapkan filter kategori pada produk aktif', function () {
    $response = $this->get('/catalog?category=outerwear');

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('products', 3)
        ->where('filters.category', 'outerwear')
        ->where('pagination.total', 3)
    );

    $props = story23CatalogProps($response);

    expect(array_unique(array_column($props['products'], 'category_slug')))
        ->toBe(['outerwear']);
});

it('AC-2.1 menerapkan urutan harga pada produk aktif', function () {
    $ascending = $this->get('/catalog?sort=price_asc');
    $ascending->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('filters.sort', 'price_asc')
        ->where('products.0.price', 45000)
        ->where('products.11.price', 315000)
    );

    $descending = $this->get('/catalog?sort=price_desc');
    $descending->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('filters.sort', 'price_desc')
        ->where('products.0.price', 459000)
    );
});

it('AC-2.1 memaginasi daftar produk aktif', function () {
    $response = $this->get('/catalog?page=2');

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('products', 2)
        ->where('pagination.current_page', 2)
        ->where('pagination.from', 13)
        ->where('pagination.to', 14)
        ->where('pagination.has_previous', true)
        ->where('pagination.has_next', false)
    );

    $props = story23CatalogProps($response);

    expect(array_column($props['products'], 'id'))->each->toBeInt();

    // Halaman di luar rentang dikembalikan ke halaman terakhir, bukan halaman kosong.
    $this->get('/catalog?page=999')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('pagination.current_page', 2)
            ->where('pagination.has_next', false)
            ->has('products', 2)
        );
});

it('AC-2.2 menampilkan hasil kosong beserta saran mengubah filter', function () {
    $response = $this->get('/catalog?q=tidak-ada-produk-ini');

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('products', 0)
        ->where('filters.q', 'tidak-ada-produk-ini')
        ->where('pagination.total', 0)
        ->where('pagination.from', null)
        ->where('pagination.to', null)
        ->where('pagination.last_page', 1)
    );

    // Frontend menampilkan saran ubah filter + tombol reset saat products kosong.
    expect(story23CatalogProps($response)['products'])->toBe([]);
});

it('AC-2.3 tidak pernah menampilkan produk nonaktif', function () {
    $firstPage = story23CatalogProps($this->get('/catalog?sort=name_asc&page=1'));
    $secondPage = story23CatalogProps($this->get('/catalog?sort=name_asc&page=2'));

    $slugs = array_merge(
        array_column($firstPage['products'], 'slug'),
        array_column($secondPage['products'], 'slug'),
    );

    expect($slugs)
        ->not->toContain('dress-sample-lama')
        ->not->toContain('blouse-arsip-musim-lalu')
        ->not->toContain('produk-kategori-arsip');

    // Kata kunci yang hanya ada pada produk nonaktif tetap tidak menemukan apa pun.
    $this->get('/catalog?q=zuriat')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('products', 0));

    $this->get('/catalog?q=Sample Lama')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('products', 0));

    // Filter kategori nonaktif juga kosong, dan hitungan kategori hanya produk aktif.
    $this->get('/catalog?category=arsip')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('products', 0)
            ->where('pagination.total', 0)
        );

    $default = story23CatalogProps($this->get('/catalog'));
    $categories = collect($default['categories'])->keyBy('slug');

    expect($categories)->not->toHaveKey('arsip');
    expect($categories['dress']['products_count'])->toBe(4);
    expect($categories['blouse']['products_count'])->toBe(4);
});

it('AC-2.7 pengunjung dapat mengakses katalog tanpa login', function () {
    $this->assertGuest();

    $this->get('/catalog')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('storefront/catalog/index')
            ->has('products')
        );
});

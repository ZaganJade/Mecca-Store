<?php

use App\Modules\Catalog\Domain\Category;
use App\Modules\Catalog\Domain\Product;
use App\Modules\Catalog\Domain\ProductMedia;
use App\Modules\Catalog\Domain\ProductVariant;
use App\Modules\Inventory\Domain\StockBalance;
use Database\Seeders\CatalogDemoSeeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

// Story 2.3 — Katalog Publik: Daftar, Cari, Filter (AC-2.1, AC-2.2, AC-2.3, AC-2.7)
// Katalog membaca tabel Catalog; data aktif berasal dari CatalogDemoSeeder.

/**
 * @return array<string, mixed>
 */
function story23CatalogProps(TestResponse $response): array
{
    /** @var array{props: array<string, mixed>} $page */
    $page = $response->viewData('page');

    return $page['props'];
}

beforeEach(function () {
    Storage::fake('public');
    $this->seed(CatalogDemoSeeder::class);

    $dress = Category::query()->where('slug', 'dress')->firstOrFail();
    $blouse = Category::query()->where('slug', 'blouse')->firstOrFail();

    // Produk nonaktif: tidak boleh muncul di daftar, cari, filter, urutan, atau pagination (AC-2.3).
    ProductVariant::factory()->for(Product::factory()->inactive()->for($dress)->create([
        'name' => 'Dress Sample Lama',
        'slug' => 'dress-sample-lama',
        'description' => 'Arsip internal butik dengan kode zuriat.',
    ]))->create(['price_retail' => 1000]);

    ProductVariant::factory()->for(Product::factory()->inactive()->for($blouse)->create([
        'name' => 'Blouse Arsip Musim Lalu',
        'slug' => 'blouse-arsip-musim-lalu',
        'description' => 'Stok lama yang tidak dijual lagi.',
    ]))->create(['price_retail' => 2000]);

    // Produk aktif di kategori nonaktif juga tidak boleh muncul di katalog publik.
    $archive = Category::factory()->inactive()->create(['name' => 'Koleksi Arsip', 'slug' => 'arsip', 'sort_order' => 99]);
    ProductVariant::factory()->for(Product::factory()->for($archive)->create([
        'name' => 'Produk Kategori Arsip',
        'slug' => 'produk-kategori-arsip',
    ]))->create(['price_retail' => 3000]);

    // Produk aktif tanpa SKU aktif tidak punya harga jual, jadi tidak ditampilkan.
    ProductVariant::factory()->inactive()->for(Product::factory()->for($dress)->create([
        'name' => 'Dress Tanpa SKU Aktif',
        'slug' => 'dress-tanpa-sku-aktif',
    ]))->create(['price_retail' => 4000]);
});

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
        // Terbaru = id terbesar, yaitu produk demo terakhir yang di-seed.
        ->where('products.0.slug', 'blouse-shirt-oxford')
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

    // Kata kunci juga dicocokkan ke deskripsi ("potongan A-line")...
    $this->get('/catalog?q=a-line')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('products', 1)
            ->where('products.0.slug', 'dress-batik-parang')
        );

    // ...dan ke nama kategori: produk ini tidak menyebut "aksesoris" di nama atau deskripsinya.
    $aksesoris = Category::query()->where('slug', 'aksesoris')->firstOrFail();
    ProductVariant::factory()->for(Product::factory()->for($aksesoris)->create([
        'name' => 'Kalung Mutiara',
        'slug' => 'kalung-mutiara',
        'description' => 'Kalung mutiara air tawar.',
    ]))->create();

    $slugs = array_column(story23CatalogProps($this->get('/catalog?q=aksesoris'))['products'], 'slug');

    expect($slugs)->toHaveCount(4)->toContain('kalung-mutiara');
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

it('AC-2.1 menerapkan urutan nama pada produk aktif', function () {
    $this->get('/catalog?sort=name_asc')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.sort', 'name_asc')
            ->where('products.0.slug', 'aksesoris-bros-mutiara')
            ->where('products.1.slug', 'aksesoris-hijab-segi-empat')
        );

    $this->get('/catalog?sort=name_desc')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.sort', 'name_desc')
            ->where('products.0.slug', 'outerwear-kimono')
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
        ->not->toContain('produk-kategori-arsip')
        ->not->toContain('dress-tanpa-sku-aktif');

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

it('AC-2.1 setiap tautan produk di katalog membuka halaman detail', function () {
    $slugs = [];

    foreach ([1, 2] as $page) {
        foreach (story23CatalogProps($this->get('/catalog?page='.$page))['products'] as $product) {
            expect($product['url'])->toBe('/products/'.$product['slug']);

            $this->get($product['url'])
                ->assertOk()
                ->assertInertia(fn (Assert $detail) => $detail
                    ->component('storefront/catalog/product')
                    ->where('product.slug', $product['slug'])
                    ->where('product.sold_out', false)
                );

            $slugs[] = $product['slug'];
        }
    }

    expect($slugs)->toHaveCount(14)->toContain('dress-batik-parang');
});

it('AC-2.1 memakai harga SKU aktif termurah dan gambar pertama produk', function () {
    $category = Category::query()->where('slug', 'outerwear')->firstOrFail();
    $product = Product::factory()->for($category)->create(['name' => 'Rompi Tenun Ikat', 'slug' => 'rompi-tenun-ikat']);
    ProductVariant::factory()->for($product)->create(['price_retail' => 150_000]);
    ProductVariant::factory()->for($product)->create(['price_retail' => 120_000]);
    ProductVariant::factory()->inactive()->for($product)->create(['price_retail' => 50_000]);
    ProductMedia::factory()->for($product)->create(['path' => 'catalog/products/kedua.jpg', 'sort_order' => 2]);
    ProductMedia::factory()->for($product)->create(['path' => 'catalog/products/utama.jpg', 'sort_order' => 1]);

    $props = story23CatalogProps($this->get('/catalog?q=tenun ikat'));

    expect($props['products'])->toHaveCount(1);
    expect($props['products'][0])->toMatchArray([
        'slug' => 'rompi-tenun-ikat',
        'price' => 120_000,
        'category_slug' => 'outerwear',
        'image_url' => Storage::disk('public')->url('catalog/products/utama.jpg'),
    ]);
});

it('AC-2.1 pencarian memperlakukan karakter wildcard sebagai teks biasa', function () {
    $this->get('/catalog?q=%25')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('products', 0));

    $this->get('/catalog?q=_')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('products', 0));
});

it('seed katalog demo aman dijalankan ulang dan memberi stok awal', function () {
    $this->seed(CatalogDemoSeeder::class);

    expect(Category::query()->whereIn('slug', ['dress', 'blouse', 'outerwear', 'aksesoris'])->count())->toBe(4);
    expect(Product::query()->where('slug', 'dress-batik-parang')->count())->toBe(1);

    $variants = ProductVariant::query()->where('sku', 'like', 'MCS-%')->pluck('id');
    expect(StockBalance::query()->whereIn('product_variant_id', $variants)->count())->toBe($variants->count());
    expect(StockBalance::query()->whereIn('product_variant_id', $variants)->pluck('on_hand')->unique()->all())->toBe([10]);

    $batik = Product::query()->where('slug', 'dress-batik-parang')->firstOrFail();
    expect($batik->media)->toHaveCount(1);
    Storage::disk('public')->assertExists($batik->media->first()->path);
});

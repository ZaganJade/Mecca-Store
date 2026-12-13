<?php

namespace Database\Seeders;

use App\Modules\Catalog\Domain\CatalogStatus;
use App\Modules\Catalog\Domain\Category;
use App\Modules\Catalog\Domain\Product;
use App\Modules\Catalog\Domain\ProductMedia;
use App\Modules\Catalog\Domain\ProductVariant;
use App\Modules\Inventory\Actions\RecordStockMovement;
use App\Modules\Inventory\Domain\StockBalance;
use App\Modules\Inventory\Domain\StockMovementType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Data katalog demo untuk development lokal (bukan produksi).
 *
 * Mengisi kategori, produk, SKU, gambar, dan stok awal supaya katalog publik
 * dan halaman detail produk bisa dicoba setelah `migrate --seed`. Aman
 * dijalankan berulang: baris dicari lewat slug/SKU dan stok awal hanya
 * dicatat sekali per SKU.
 */
class CatalogDemoSeeder extends Seeder
{
    /**
     * @var list<array{name: string, slug: string, sort_order: int}>
     */
    private const CATEGORIES = [
        ['name' => 'Dress', 'slug' => 'dress', 'sort_order' => 1],
        ['name' => 'Blouse', 'slug' => 'blouse', 'sort_order' => 2],
        ['name' => 'Outerwear', 'slug' => 'outerwear', 'sort_order' => 3],
        ['name' => 'Aksesoris', 'slug' => 'aksesoris', 'sort_order' => 4],
    ];

    /**
     * Gambar `image` diambil dari public/images/products.
     *
     * @var list<array{name: string, slug: string, category: string, description: string, price: int, weight: int, sizes: list<string|null>, color: string, image: string}>
     */
    private const PRODUCTS = [
        ['name' => 'Dress Batik Parang', 'slug' => 'dress-batik-parang', 'category' => 'dress', 'description' => 'Dress batik motif parang dengan potongan A-line.', 'price' => 289000, 'weight' => 450, 'sizes' => ['S', 'M', 'L'], 'color' => 'Cokelat', 'image' => 'product-1.webp'],
        ['name' => 'Dress Midi Lurik', 'slug' => 'dress-midi-lurik', 'category' => 'dress', 'description' => 'Dress midi kain lurik nyaman untuk sehari-hari.', 'price' => 315000, 'weight' => 480, 'sizes' => ['S', 'M', 'L'], 'color' => 'Krem', 'image' => 'product-2.webp'],
        ['name' => 'Dress Pesta Satin', 'slug' => 'dress-pesta-satin', 'category' => 'dress', 'description' => 'Dress satin untuk acara pesta dan formal.', 'price' => 459000, 'weight' => 520, 'sizes' => ['M', 'L'], 'color' => 'Maroon', 'image' => 'product-3.webp'],
        ['name' => 'Dress Casual Katun', 'slug' => 'dress-casual-katun', 'category' => 'dress', 'description' => 'Dress katun santai dengan saku samping.', 'price' => 199000, 'weight' => 400, 'sizes' => ['S', 'M', 'L', 'XL'], 'color' => 'Navy', 'image' => 'product-4.webp'],
        ['name' => 'Blouse Voal Polos', 'slug' => 'blouse-voal-polos', 'category' => 'blouse', 'description' => 'Blouse voal polos yang ringan dan mudah dipadukan.', 'price' => 149000, 'weight' => 250, 'sizes' => ['S', 'M', 'L'], 'color' => 'Putih', 'image' => 'product-5.webp'],
        ['name' => 'Blouse Tunik Brokat', 'slug' => 'blouse-tunik-brokat', 'category' => 'blouse', 'description' => 'Tunik brokat dengan detail bordir halus.', 'price' => 249000, 'weight' => 320, 'sizes' => ['M', 'L', 'XL'], 'color' => 'Dusty Pink', 'image' => 'product-6.webp'],
        ['name' => 'Blouse Linen Lengan Panjang', 'slug' => 'blouse-linen-lengan-panjang', 'category' => 'blouse', 'description' => 'Blouse linen lengan panjang, adem untuk kerja.', 'price' => 189000, 'weight' => 280, 'sizes' => ['S', 'M', 'L'], 'color' => 'Sage', 'image' => 'product-7.webp'],
        ['name' => 'Outerwear Kimono', 'slug' => 'outerwear-kimono', 'category' => 'outerwear', 'description' => 'Kimono outer dengan motif tenun tradisional.', 'price' => 275000, 'weight' => 350, 'sizes' => [null], 'color' => 'Hitam', 'image' => 'product-8.webp'],
        ['name' => 'Outerwear Blazer Kancing', 'slug' => 'outerwear-blazer-kancing', 'category' => 'outerwear', 'description' => 'Blazer kancing satu baris untuk tampilan rapi.', 'price' => 389000, 'weight' => 600, 'sizes' => ['S', 'M', 'L'], 'color' => 'Abu', 'image' => 'product-9.webp'],
        ['name' => 'Outerwear Cardigan Rajut', 'slug' => 'outerwear-cardigan-rajut', 'category' => 'outerwear', 'description' => 'Cardigan rajut lembut dengan saku depan.', 'price' => 229000, 'weight' => 420, 'sizes' => ['M', 'L'], 'color' => 'Mocca', 'image' => 'product-10.webp'],
        ['name' => 'Aksesoris Pashmina', 'slug' => 'aksesoris-pashmina', 'category' => 'aksesoris', 'description' => 'Pashmina warna netral dengan tekstur lembut.', 'price' => 99000, 'weight' => 150, 'sizes' => [null], 'color' => 'Taupe', 'image' => 'product-11.webp'],
        ['name' => 'Aksesoris Hijab Segi Empat', 'slug' => 'aksesoris-hijab-segi-empat', 'category' => 'aksesoris', 'description' => 'Hijab segi empat bahan voal mudah dibentuk.', 'price' => 79000, 'weight' => 120, 'sizes' => [null], 'color' => 'Maroon', 'image' => 'product-12.webp'],
        ['name' => 'Aksesoris Bros Mutiara', 'slug' => 'aksesoris-bros-mutiara', 'category' => 'aksesoris', 'description' => 'Bros mutiara sintetis untuk pelengkap hijab.', 'price' => 45000, 'weight' => 50, 'sizes' => [null], 'color' => 'Putih', 'image' => 'product-13.webp'],
        ['name' => 'Blouse Shirt Oxford', 'slug' => 'blouse-shirt-oxford', 'category' => 'blouse', 'description' => 'Kemeja oxford dengan kerah klasik.', 'price' => 209000, 'weight' => 300, 'sizes' => ['S', 'M', 'L', 'XL'], 'color' => 'Biru Muda', 'image' => 'product-14.webp'],
    ];

    private const INITIAL_STOCK = 10;

    public function run(RecordStockMovement $stock): void
    {
        $categoryIds = [];

        foreach (self::CATEGORIES as $row) {
            $category = Category::query()->updateOrCreate(
                ['slug' => $row['slug']],
                ['name' => $row['name'], 'status' => CatalogStatus::Active, 'sort_order' => $row['sort_order']],
            );
            $categoryIds[$row['slug']] = $category->id;
        }

        foreach (self::PRODUCTS as $index => $row) {
            $product = Product::query()->updateOrCreate(
                ['slug' => $row['slug']],
                [
                    'category_id' => $categoryIds[$row['category']],
                    'name' => $row['name'],
                    'description' => $row['description'],
                    'status' => CatalogStatus::Active,
                ],
            );

            foreach ($row['sizes'] as $size) {
                $sku = sprintf('MCS-%03d-%s', $index + 1, $size ?? 'ALL');

                $variant = ProductVariant::query()->updateOrCreate(
                    ['sku' => $sku],
                    [
                        'product_id' => $product->id,
                        'size' => $size,
                        'color' => $row['color'],
                        'weight_gram' => $row['weight'],
                        'price_retail' => $row['price'],
                        'status' => CatalogStatus::Active,
                    ],
                );

                if (! StockBalance::query()->where('product_variant_id', $variant->id)->exists()) {
                    $stock->handle($variant->id, StockMovementType::In, self::INITIAL_STOCK, reason: 'Stok awal data demo');
                }
            }

            $this->seedImage($product, $row['image']);
        }
    }

    private function seedImage(Product $product, string $file): void
    {
        $source = public_path('images/products/'.$file);

        if (! File::exists($source) || $product->media()->exists()) {
            return;
        }

        $path = "catalog/products/{$product->id}/{$file}";
        Storage::disk('public')->put($path, File::get($source));

        ProductMedia::query()->create([
            'product_id' => $product->id,
            'path' => $path,
            'alt_text' => $product->name,
            'sort_order' => 0,
        ]);
    }
}

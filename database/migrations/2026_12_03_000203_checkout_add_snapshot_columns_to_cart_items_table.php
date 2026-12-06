<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cart_items', function (Blueprint $table) {
            // Snapshot tampilan agar produk yang nonaktif/dihapus tetap dapat
            // dikenali pengguna saat cart dibuka kembali (AC-3.5).
            $table->string('sku', 64)->nullable()->after('product_variant_id');
            $table->string('product_name')->nullable()->after('sku');
            $table->string('variant_label')->nullable()->after('product_name');
        });

        DB::table('cart_items as item')
            ->join('product_variants as variant', 'variant.id', '=', 'item.product_variant_id')
            ->join('products as product', 'product.id', '=', 'variant.product_id')
            ->select('item.id', 'variant.sku', 'variant.size', 'variant.color', 'product.name')
            ->chunkById(500, function ($rows): void {
                foreach ($rows as $row) {
                    $labels = array_filter([$row->size, $row->color], fn ($label) => $label !== null && $label !== '');
                    DB::table('cart_items')->where('id', $row->id)->update([
                        'sku' => $row->sku,
                        'product_name' => $row->name,
                        'variant_label' => $labels === [] ? null : implode(' / ', $labels),
                    ]);
                }
            }, 'item.id', 'id');
    }

    public function down(): void
    {
        Schema::table('cart_items', function (Blueprint $table) {
            $table->dropColumn(['sku', 'product_name', 'variant_label']);
        });
    }
};

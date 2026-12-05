<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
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
    }

    public function down(): void
    {
        Schema::table('cart_items', function (Blueprint $table) {
            $table->dropColumn(['sku', 'product_name', 'variant_label']);
        });
    }
};

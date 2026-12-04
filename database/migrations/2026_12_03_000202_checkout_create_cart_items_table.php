<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cart_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cart_id')->constrained('carts')->cascadeOnDelete();
            // Referensi lintas modul ke Catalog (DAT-10) tanpa foreign key fisik (AD-9).
            $table->unsignedBigInteger('product_variant_id');
            $table->unsignedInteger('qty');
            // Snapshot harga tampilan; harga final dihitung Pricing saat checkout (BRULE-02).
            $table->unsignedBigInteger('unit_price');
            $table->timestamps();

            // Satu SKU hanya boleh muncul satu kali per cart (FR-009, AC-3.2).
            $table->unique(['cart_id', 'product_variant_id']);
            $table->index('product_variant_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cart_items');
    }
};

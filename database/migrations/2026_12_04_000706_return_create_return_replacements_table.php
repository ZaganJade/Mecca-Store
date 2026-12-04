<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Replacement barang retur (FR-037, BRULE-22). WAJIB punya referensi sendiri:
        // order pengganti, shipment pengganti, dan movement tersendiri, agar tidak
        // tertukar dengan order/retur asal.
        // Satu baris per hari menjadi titik penguncian nomor replacement.
        Schema::create('return_replacement_sequences', function (Blueprint $table) {
            $table->string('date', 8)->primary();
            $table->unsignedBigInteger('last_number')->default(0);
        });

        Schema::create('return_replacements', function (Blueprint $table) {
            $table->id();
            $table->string('replacement_number', 40)->unique();

            // Asal: retur yang memicu replacement.
            $table->unsignedBigInteger('return_id')->index();
            $table->string('return_number', 40);

            // Order asal dan order pengganti (dua hal berbeda, BRULE-22).
            $table->string('origin_order_number', 40)->index();
            $table->string('replacement_order_number', 40)->nullable()->unique();

            // Shipment pengganti, terpisah dari shipment asal.
            $table->string('replacement_shipment_number', 40)->nullable()->unique();

            // Movement penambah stok pengganti, terpisah dari movement retur.
            $table->string('movement_reference', 100)->nullable()->unique();

            $table->foreignId('product_variant_id')->constrained('product_variants')->restrictOnDelete();
            $table->unsignedInteger('quantity')->default(1);
            $table->string('status', 30)->index();
            $table->string('notes', 500)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['return_id', 'product_variant_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('return_replacements');
        Schema::dropIfExists('return_replacement_sequences');
    }
};

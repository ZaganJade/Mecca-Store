<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Hasil inspeksi barang retur (FR-036, BRULE-21). Baris ini menjadi kunci
        // idempotensi restock: satu inspeksi hanya boleh menghasilkan satu movement.
        Schema::create('return_inspections', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('return_id')->index();
            $table->string('return_number', 40);
            $table->foreignId('product_variant_id')->constrained('product_variants')->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->string('result', 20)->index();
            $table->string('notes', 500)->nullable();
            $table->foreignId('inspector_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['return_id', 'product_variant_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('return_inspections');
    }
};

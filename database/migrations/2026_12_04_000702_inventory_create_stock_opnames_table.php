<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Dokumen opname (FR-024). Status mengikuti FSD 5.3.6; hanya `applied` yang
        // menghasilkan movement ADJUST (BRULE-23).
        Schema::create('stock_opnames', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('status', 30)->index();
            $table->string('notes', 500)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('decision_reason', 500)->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('variance_computed_at')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamp('applied_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });

        // Baris hitung fisik per SKU. `variance` = counted_on_hand - system_on_hand,
        // dihitung ulang oleh job (ARC-03) sebelum diajukan.
        Schema::create('stock_opname_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_opname_id')->constrained('stock_opnames')->cascadeOnDelete();
            $table->foreignId('product_variant_id')->constrained('product_variants')->restrictOnDelete();
            $table->unsignedInteger('system_on_hand');
            $table->unsignedInteger('counted_on_hand');
            $table->integer('variance');
            $table->unsignedBigInteger('variance_value');
            $table->timestamps();

            $table->unique(['stock_opname_id', 'product_variant_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_opname_lines');
        Schema::dropIfExists('stock_opnames');
    }
};

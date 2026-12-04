<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Versi HPP per SKU, immutable setelah dibuat (BRULE-14, FR-027).
        Schema::create('hpp_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_variant_id')->constrained('product_variants')->restrictOnDelete();
            $table->unsignedInteger('version_no');
            $table->timestamp('effective_from');
            $table->unsignedBigInteger('total');
            $table->boolean('is_complete');
            $table->string('notes', 500)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at');

            $table->unique(['product_variant_id', 'version_no']);
            $table->index(['product_variant_id', 'effective_from']);
        });

        // Komponen biaya per versi (FR-026).
        Schema::create('hpp_components', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hpp_version_id')->constrained('hpp_versions')->cascadeOnDelete();
            $table->string('component', 40);
            $table->string('label', 100);
            $table->unsignedBigInteger('amount');

            $table->index('hpp_version_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hpp_components');
        Schema::dropIfExists('hpp_versions');
    }
};

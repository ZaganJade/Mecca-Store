<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sku_price_lists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_variant_id')->constrained('product_variants')->cascadeOnDelete();
            $table->string('channel', 16);
            $table->string('agent_level_code', 32)->nullable();
            $table->foreignId('hpp_version_id')->nullable()->constrained('hpp_versions')->nullOnDelete();
            $table->unsignedBigInteger('price');
            $table->integer('margin_bps')->nullable();
            $table->timestamp('effective_from');
            $table->foreignId('price_approval_id')->nullable()->constrained('price_approvals')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at');

            $table->index(['product_variant_id', 'channel', 'agent_level_code', 'effective_from'], 'sku_price_lists_lookup_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sku_price_lists');
    }
};

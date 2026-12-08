<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('price_approvals', function (Blueprint $table) {
            $table->id();
            $table->string('approval_type', 64)->default('price_below_floor');
            $table->foreignId('product_variant_id')->constrained('product_variants')->cascadeOnDelete();
            $table->string('channel', 16);
            $table->string('agent_level_code', 32)->nullable();
            $table->foreignId('hpp_version_id')->nullable()->constrained('hpp_versions')->nullOnDelete();
            $table->unsignedBigInteger('hpp_snapshot')->nullable();
            $table->unsignedBigInteger('current_price')->nullable();
            $table->unsignedBigInteger('proposed_price');
            $table->integer('margin_bps');
            $table->integer('floor_margin_bps');
            $table->timestamp('effective_from')->nullable();
            $table->string('status', 16)->default('pending');
            $table->text('reason');
            $table->text('decision_reason')->nullable();
            $table->foreignId('requested_by')->constrained('users');
            $table->foreignId('decided_by')->nullable()->constrained('users');
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            $table->index(['product_variant_id', 'status']);
            $table->index(['approval_type', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('price_approvals');
    }
};

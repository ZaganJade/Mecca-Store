<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Level agen (FR-033). Seed awal dari fixture PRD §12A: Silver dan Gold.
        Schema::create('agent_levels', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('label', 60);
            $table->unsignedInteger('discount_bps');
            $table->unsignedInteger('min_order_qty');
            $table->string('stock_visibility', 20);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_levels');
    }
};

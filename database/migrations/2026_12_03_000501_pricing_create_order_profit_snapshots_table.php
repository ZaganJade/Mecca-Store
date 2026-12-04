<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // DAT-19: snapshot biaya dan contribution profit per order (FR-031, BRULE-15..17).
        Schema::create('order_profit_snapshots', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id')->unique();
            $table->unsignedBigInteger('item_revenue');
            $table->unsignedBigInteger('promo_discount');
            $table->unsignedBigInteger('hpp_total');
            $table->boolean('hpp_complete');
            $table->unsignedBigInteger('payment_fee')->nullable();
            $table->unsignedBigInteger('shipping_charged');
            $table->unsignedBigInteger('shipping_actual')->nullable();
            $table->unsignedBigInteger('shipping_subsidy')->default(0);
            $table->unsignedBigInteger('other_costs')->default(0);
            $table->unsignedBigInteger('refunded_item_amount')->default(0);
            $table->unsignedBigInteger('reversed_hpp')->default(0);
            // Profit bisa negatif, satu-satunya kolom rupiah bertanda.
            $table->bigInteger('contribution_profit');
            $table->boolean('is_complete');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_profit_snapshots');
    }
};

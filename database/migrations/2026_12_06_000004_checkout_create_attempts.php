<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('checkout_attempts', function (Blueprint $table): void {
            $table->id();
            $table->uuid('token')->unique();
            $table->foreignId('cart_id')->constrained()->restrictOnDelete();
            $table->string('review_hash', 64);
            $table->unsignedBigInteger('order_id')->nullable();
            $table->timestamps();
        });
        Schema::table('orders', function (Blueprint $table): void {
            $table->json('agent_snapshot')->nullable();
            $table->json('shipping_snapshot')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('checkout_attempts');
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn(['agent_snapshot', 'shipping_snapshot']));
    }
};

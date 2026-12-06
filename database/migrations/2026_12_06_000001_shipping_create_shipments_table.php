<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained('orders')->cascadeOnDelete();
            $table->string('courier', 50);
            $table->string('service', 50)->default('REG');
            $table->string('awb', 100)->nullable()->index();
            $table->string('label_url', 255)->nullable();
            $table->string('status', 30)->default('label_created')->index();
            $table->string('idempotency_key', 120)->unique();
            $table->text('packing_notes')->nullable();
            $table->text('handover_notes')->nullable();
            $table->text('failure_reason')->nullable();
            $table->timestamp('packed_at')->nullable();
            $table->timestamp('label_created_at')->nullable();
            $table->timestamp('handed_over_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->foreignId('packed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('handed_over_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipments');
    }
};

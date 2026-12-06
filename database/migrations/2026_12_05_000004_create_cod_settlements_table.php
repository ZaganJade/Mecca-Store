<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cod_settlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->unique()->constrained('payments')->cascadeOnDelete();
            $table->foreignId('order_id')->unique()->constrained('orders')->cascadeOnDelete();
            $table->string('courier_code', 50)->nullable();
            $table->unsignedBigInteger('expected_amount');
            $table->unsignedBigInteger('collected_amount')->nullable();
            $table->unsignedBigInteger('settled_amount')->nullable();
            $table->bigInteger('discrepancy_amount')->default(0);
            $table->string('status', 30)->default('awaiting_collection')->index();
            $table->string('settlement_reference', 150)->nullable();
            $table->timestamp('collected_at')->nullable();
            $table->timestamp('settled_at')->nullable();
            $table->text('discrepancy_reason')->nullable();
            $table->text('reconciliation_notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reconciled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reconciled_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cod_settlements');
    }
};

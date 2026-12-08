<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('returns', function (Blueprint $table): void {
            $table->id();
            $table->string('return_number', 45)->unique();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('customer_id')->constrained('users')->restrictOnDelete();
            $table->string('status', 30)->index();
            $table->string('reason_code', 30);
            $table->text('reason');
            $table->string('requested_resolution', 20);
            $table->string('resolution', 20)->nullable();
            $table->boolean('requires_physical_return')->nullable();
            $table->string('inspection_result', 30)->nullable();
            $table->string('restock_decision', 30)->nullable();
            $table->string('return_awb', 150)->nullable();
            $table->timestamp('delivered_at');
            $table->timestamp('window_expires_at');
            $table->timestamp('response_due_at')->nullable();
            $table->timestamp('ship_back_due_at')->nullable();
            $table->text('decision_reason')->nullable();
            $table->timestamps();
        });
        Schema::create('return_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('return_id')->constrained('returns')->restrictOnDelete();
            $table->foreignId('order_item_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('product_variant_id')->nullable();
            $table->string('sku');
            $table->string('product_name');
            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('eligible_item_amount');
            $table->unique(['return_id', 'order_item_id']);
        });
        Schema::create('return_evidence', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('return_id')->constrained('returns')->restrictOnDelete();
            $table->string('path')->unique();
            $table->string('mime_type', 60);
            $table->unsignedBigInteger('bytes');
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at');
        });
        Schema::create('return_status_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('return_id')->constrained('returns')->restrictOnDelete();
            $table->string('transition', 10);
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->foreignId('actor_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('reason')->nullable();
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('return_status_histories');
        Schema::dropIfExists('return_evidence');
        Schema::dropIfExists('return_items');
        Schema::dropIfExists('returns');
    }
};

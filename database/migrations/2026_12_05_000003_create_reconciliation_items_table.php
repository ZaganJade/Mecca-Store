<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reconciliation_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->nullable()->constrained('payments')->nullOnDelete();
            $table->foreignId('payment_event_id')->nullable()->constrained('payment_events')->nullOnDelete();
            $table->string('provider', 50);
            $table->string('provider_ref', 150)->nullable()->index();
            $table->string('reason', 80); // amount_mismatch, reference_not_found, late_payment, etc.
            $table->unsignedBigInteger('expected_amount')->nullable();
            $table->unsignedBigInteger('received_amount')->nullable();
            $table->string('status', 30)->default('open'); // open, resolved, dismissed
            $table->text('notes')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reconciliation_items');
    }
};

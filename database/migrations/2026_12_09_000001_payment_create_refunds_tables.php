<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('refund_approvals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payment_id')->constrained('payments')->restrictOnDelete();
            $table->unsignedBigInteger('return_id')->nullable()->index();
            $table->string('return_number', 45)->nullable()->index();
            $table->string('idempotency_key', 100)->unique();
            $table->string('channel', 30);
            $table->unsignedBigInteger('amount');
            $table->unsignedBigInteger('threshold_snapshot');
            $table->string('status', 20)->index();
            $table->text('reason');
            $table->json('manual_transfer_details')->nullable();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('decision_notes')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            $table->index(['payment_id', 'status']);
        });

        Schema::create('refunds', function (Blueprint $table): void {
            $table->id();
            $table->string('refund_number', 45)->unique();
            $table->foreignId('payment_id')->constrained('payments')->restrictOnDelete();
            $table->unsignedBigInteger('return_id')->nullable()->index();
            $table->string('return_number', 45)->nullable()->index();
            $table->foreignId('refund_approval_id')->nullable()->constrained('refund_approvals')->nullOnDelete();
            $table->foreignId('reconciliation_item_id')->nullable()->constrained('reconciliation_items')->nullOnDelete();
            $table->string('idempotency_key', 100)->unique();
            $table->string('channel', 30);
            $table->string('provider', 50);
            $table->string('provider_refund_ref', 150)->nullable()->index();
            $table->string('status', 20)->index();
            $table->unsignedBigInteger('amount');
            $table->text('reason');
            $table->json('manual_transfer_details')->nullable();
            $table->string('manual_transfer_reference', 150)->nullable();
            $table->unsignedInteger('attempt_count')->default(1);
            $table->text('failure_reason')->nullable();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('succeeded_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->timestamps();

            $table->index(['payment_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refunds');
        Schema::dropIfExists('refund_approvals');
    }
};

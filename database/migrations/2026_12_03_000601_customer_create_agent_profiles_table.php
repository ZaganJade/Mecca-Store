<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Agen (DAT-06): status pending/active/suspended/rejected sesuai FSD 5.3.6.
        Schema::create('agent_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('business_name', 120);
            $table->string('phone', 32);
            $table->string('city', 120);
            $table->string('sales_channel', 255)->nullable();
            $table->string('status', 20)->index();
            $table->string('level', 30)->nullable();
            $table->unsignedInteger('min_order_qty')->nullable();
            $table->timestamp('effective_from')->nullable();
            $table->string('status_reason', 500)->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('status_changed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_profiles');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Riwayat perubahan status agen, append-only (DAT-09, BRULE-26). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agent_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agent_profile_id')->constrained('agent_profiles')->cascadeOnDelete();
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20);
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_role', 20);
            $table->string('reason', 500)->nullable();
            $table->timestamp('created_at');

            $table->index(['agent_profile_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_status_histories');
    }
};

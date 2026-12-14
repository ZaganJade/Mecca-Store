<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DAT-37 integration_configs: hanya penunjuk secret (secret_ref), hint termask, dan tanggal rotasi.
// Nilai secret tidak pernah disimpan di database (BRULE-27, SEC-07).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('integration_configs', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 40)->unique();
            $table->string('environment', 20);
            $table->string('secret_ref', 80)->nullable();
            $table->string('secret_hint', 20)->nullable();
            $table->timestamp('rotated_at')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('integration_configs');
    }
};

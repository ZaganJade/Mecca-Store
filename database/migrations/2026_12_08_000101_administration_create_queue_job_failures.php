<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('queue_job_failures', function (Blueprint $table): void {
            $table->uuid('correlation_id')->primary();
            $table->string('job_name');
            $table->string('queue', 100);
            $table->string('object_type', 40)->nullable();
            $table->unsignedBigInteger('object_id')->nullable();
            $table->unsignedInteger('attempts');
            $table->string('error_type');
            $table->timestamp('failed_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('queue_job_failures');
    }
};

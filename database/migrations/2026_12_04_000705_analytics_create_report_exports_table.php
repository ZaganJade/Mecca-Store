<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Permintaan ekspor laporan (FR-041, AC-13). File CSV disimpan di disk private
        // dan diunduh lewat signed URL; baris ini menyimpan status dan masa berlaku.
        Schema::create('report_exports', function (Blueprint $table) {
            $table->id();
            $table->string('report', 40)->index();
            $table->string('status', 20)->index();
            $table->date('period_from');
            $table->date('period_to');
            $table->string('path', 255)->nullable();
            $table->unsignedInteger('rows')->default(0);
            $table->string('failure_reason', 500)->nullable();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['requested_by', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_exports');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('returns', function (Blueprint $table): void {
            $table->unsignedInteger('info_request_evidence_count')->default(0);
            $table->string('resolution_reference')->nullable();
            $table->timestamp('resolution_completed_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('returns', fn (Blueprint $table) => $table->dropColumn(['info_request_evidence_count', 'resolution_reference', 'resolution_completed_at']));
    }
};

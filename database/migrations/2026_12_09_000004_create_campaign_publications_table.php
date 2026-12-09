<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Riwayat publikasi campaign ke sosial (Story 16.2, AC-16.5). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campaign_publications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained('campaigns')->cascadeOnDelete();
            $table->string('channel', 100);
            $table->string('status', 20); // queued, published, failed
            $table->string('mode', 20)->nullable(); // auto, manual (hasil port)
            $table->string('post_ref')->nullable();
            $table->string('error_code', 50)->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campaign_publications');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Satu baris per event yang sudah diproses: listener idempotent terhadap event_id (AD-12).
        Schema::create('notification_deliveries', function (Blueprint $table) {
            $table->id();
            $table->string('event_id', 26)->unique();
            $table->string('template', 50);
            $table->string('object_type', 30);
            $table->string('object_id', 64);
            $table->string('status', 20);
            $table->string('message_id', 64)->nullable();
            $table->string('error_code', 50)->nullable();
            $table->timestamps();

            $table->index(['object_type', 'object_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_deliveries');
    }
};

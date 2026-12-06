<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipment_tracking_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained('shipments')->cascadeOnDelete();
            $table->string('raw_status', 80);
            $table->string('mapped_status', 30)->index();
            $table->string('description', 255);
            $table->string('location', 150)->nullable();
            $table->timestamp('occurred_at');
            $table->json('raw_payload');
            $table->string('dedup_hash', 64);
            $table->timestamps();

            $table->unique(['shipment_id', 'dedup_hash']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipment_tracking_events');
    }
};

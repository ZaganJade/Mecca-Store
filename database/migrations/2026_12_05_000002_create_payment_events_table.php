<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_events', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 50);
            $table->string('provider_event_id', 150);
            $table->string('provider_ref', 150)->nullable()->index();
            $table->string('event_type', 60);
            $table->unsignedBigInteger('amount')->nullable();
            $table->timestamp('occurred_at')->nullable();
            $table->json('payload');
            $table->string('status', 30)->default('received'); // received, processed, ignored, failed
            $table->timestamp('processed_at')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->unique(['provider', 'provider_event_id'], 'payment_events_provider_event_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_events');
    }
};

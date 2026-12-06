<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campaigns', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 26)->unique();
            $table->string('name', 120);
            $table->string('source', 100);
            $table->string('medium', 100);
            $table->string('destination_path', 255);
            $table->text('caption')->nullable();
            $table->string('mode', 20);
            $table->string('post_ref')->nullable();
            $table->uuid('idempotency_key')->unique();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campaigns');
    }
};

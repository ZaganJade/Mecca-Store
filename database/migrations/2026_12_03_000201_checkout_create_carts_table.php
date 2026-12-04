<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('carts', function (Blueprint $table) {
            $table->id();
            // Cart milik akun atau pengunjung. Salah satu kolom terisi (DAT-17, ARC-M06).
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->string('guest_token', 64)->nullable();
            $table->timestamps();

            $table->unique('user_id');
            $table->unique('guest_token');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('carts');
    }
};

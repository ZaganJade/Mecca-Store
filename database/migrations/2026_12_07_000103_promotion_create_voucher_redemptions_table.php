<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('voucher_redemptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('voucher_id')->constrained('vouchers')->cascadeOnDelete();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            // Identitas pemakai: `cust:<id>` untuk akun, `mail:<sha256>` untuk tamu
            // agar kuota per pengguna dapat ditegakkan tanpa menyimpan PII mentah.
            $table->string('redeemer_key', 80);
            $table->unsignedBigInteger('amount');
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['voucher_id', 'order_id'], 'voucher_redemptions_order_unique');
            $table->index(['voucher_id', 'redeemer_key'], 'voucher_redemptions_user_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('voucher_redemptions');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->string('source', 100)->default('Direct/Unknown')->index();
            $table->string('medium', 100)->nullable();
            $table->string('campaign', 100)->nullable()->index();
            $table->string('referral', 100)->nullable();
            $table->json('voucher_codes')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropIndex(['source']);
            $table->dropIndex(['campaign']);
            $table->dropColumn(['source', 'medium', 'campaign', 'referral', 'voucher_codes']);
        });
    }
};

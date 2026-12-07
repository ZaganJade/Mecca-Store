<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Order pengganti bukan penjualan baru; dipisahkan agar tidak masuk omzet.
        Schema::table('orders', function (Blueprint $table): void {
            $table->string('kind', 20)->default('sale')->index()->after('invoice_number');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropColumn('kind');
        });
    }
};

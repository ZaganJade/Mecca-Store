<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Satu order/shipment pengganti dapat mencakup beberapa baris retur.
        // Keunikan nomor order tetap dijaga tabel orders.
        Schema::table('return_replacements', function (Blueprint $table): void {
            $table->dropUnique(['replacement_order_number']);
            $table->dropUnique(['replacement_shipment_number']);
            $table->dropUnique(['movement_reference']);
            $table->foreignId('replacement_order_id')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('return_replacements', function (Blueprint $table): void {
            $table->dropColumn('replacement_order_id');
            $table->unique('replacement_order_number');
            $table->unique('replacement_shipment_number');
            $table->unique('movement_reference');
        });
    }
};

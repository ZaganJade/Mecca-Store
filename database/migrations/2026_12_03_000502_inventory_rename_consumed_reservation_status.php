<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('stock_reservations')
            ->where('status', 'committed')
            ->update(['status' => 'consumed']);
    }

    public function down(): void
    {
        DB::table('stock_reservations')
            ->where('status', 'consumed')
            ->update(['status' => 'committed']);
    }
};

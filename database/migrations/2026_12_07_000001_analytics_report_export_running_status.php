<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('report_exports')
            ->where('status', 'processing')
            ->update(['status' => 'running']);
    }

    public function down(): void
    {
        DB::table('report_exports')
            ->where('status', 'running')
            ->update(['status' => 'processing']);
    }
};

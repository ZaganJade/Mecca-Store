<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('return_inspections', function (Blueprint $table): void {
            // Inspeksi lama tidak dipaksa terkait ke retur yang tidak pernah ada.
            $table->foreignId('return_item_id')->nullable()->constrained('return_items')->restrictOnDelete();
            $table->unique('return_item_id');
            $table->string('event_id', 60)->nullable()->unique();
        });
        DB::table('return_inspections')->where('result', 'layak')->update(['result' => 'resellable']);
        DB::table('return_inspections')->where('result', 'tidak_layak')->update(['result' => 'not_resellable']);
    }

    public function down(): void
    {
        DB::table('return_inspections')->where('result', 'resellable')->update(['result' => 'layak']);
        DB::table('return_inspections')->where('result', 'not_resellable')->update(['result' => 'tidak_layak']);
        Schema::table('return_inspections', function (Blueprint $table): void {
            $table->dropUnique(['return_item_id']);
            $table->dropConstrainedForeignId('return_item_id');
            $table->dropColumn('event_id');
        });
    }
};

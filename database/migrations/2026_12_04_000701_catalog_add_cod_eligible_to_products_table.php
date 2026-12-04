<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Flag kelayakan COD per produk (FR-013, BRULE-09; fixture PRD §12A default true).
        Schema::table('products', function (Blueprint $table) {
            $table->boolean('cod_eligible')->default(true)->after('status')->index();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['cod_eligible']);
            $table->dropColumn('cod_eligible');
        });
    }
};

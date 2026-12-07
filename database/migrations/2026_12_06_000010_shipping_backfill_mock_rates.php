<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        DB::table('settings')->insertOrIgnore([
            'key' => 'shipping.mock_rates',
            'value' => json_encode([
                'same_area_per_kg' => 10_000,
                'other_area_per_kg' => 18_000,
                'express_multiplier_bps' => 15_000,
                'regular_etd_days' => '2–3',
                'express_etd_days' => '1',
            ], JSON_THROW_ON_ERROR),
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function down(): void
    {
        // No-op: this key can predate the migration or have been customized since.
    }
};

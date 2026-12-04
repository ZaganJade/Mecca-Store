<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $fixtures = [
            'security.lockout_attempts' => 5,
            'security.lockout_minutes' => 15,
            'security.reset_token_minutes' => 30,
            'security.totp_roles' => ['owner', 'admin'],

            // FIXTURE DEV — PRD §12A (bukan nilai produksi, bisa diganti owner via Settings).
            'cod.areas' => ['AREA-COD-1', 'AREA-COD-2'],
            'cod.max_order_value' => 1_500_000,
            'cod.max_failed_history' => 2,
            'cod.failed_window_days' => 90,
        ];

        $now = now();

        foreach ($fixtures as $key => $value) {
            DB::table('settings')->updateOrInsert(
                ['key' => $key],
                [
                    'value' => json_encode($value),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }
    }
}

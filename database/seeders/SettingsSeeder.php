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

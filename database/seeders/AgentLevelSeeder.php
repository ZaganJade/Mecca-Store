<?php

namespace Database\Seeders;

use App\Modules\Customer\Domain\AgentLevel;
use Illuminate\Database\Seeder;

/**
 * Level agen awal dari fixture dev PRD §12A (Silver, Gold).
 */
class AgentLevelSeeder extends Seeder
{
    public function run(): void
    {
        /** @var list<array{code: string, label: string, discount_bps: int, min_order_qty: int, stock_visibility: string}> $levels */
        $levels = SettingsSeeder::values()['agent.levels'];

        foreach ($levels as $level) {
            AgentLevel::query()->updateOrCreate(['code' => $level['code']], $level);
        }
    }
}

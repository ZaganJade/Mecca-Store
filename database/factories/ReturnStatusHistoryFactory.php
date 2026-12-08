<?php

namespace Database\Factories;

use App\Modules\Return\Domain\ReturnCase;
use App\Modules\Return\Domain\ReturnStatusHistory;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ReturnStatusHistory> */
class ReturnStatusHistoryFactory extends Factory
{
    protected $model = ReturnStatusHistory::class;

    public function definition(): array
    {
        return [
            'return_id' => ReturnCase::factory(), 'transition' => 'T-R01', 'from_status' => null,
            'to_status' => 'submitted', 'actor_id' => null, 'created_at' => now(),
        ];
    }
}

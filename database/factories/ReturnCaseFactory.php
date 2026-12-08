<?php

namespace Database\Factories;

use App\Models\User;
use App\Modules\Administration\Contracts\Settings;
use App\Modules\Order\Domain\Order;
use App\Modules\Return\Domain\ReturnCase;
use App\Modules\Return\Domain\ReturnStatus;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<ReturnCase> */
class ReturnCaseFactory extends Factory
{
    protected $model = ReturnCase::class;

    public function definition(): array
    {
        return [
            'return_number' => 'RET-'.Str::ulid(), 'order_id' => Order::factory(),
            'customer_id' => User::factory(), 'status' => ReturnStatus::Submitted,
            'reason_code' => 'defective', 'reason' => 'Fixture cacat', 'requested_resolution' => 'replacement',
            'delivered_at' => now(), 'window_expires_at' => now()->addDays((int) app(Settings::class)->get('return.window_days')),
        ];
    }
}

<?php

namespace Database\Factories;

use App\Models\User;
use App\Modules\Customer\Domain\AgentProfile;
use App\Modules\Customer\Domain\AgentStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AgentProfile>
 */
class AgentProfileFactory extends Factory
{
    protected $model = AgentProfile::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'business_name' => 'Toko '.fake()->lastName(),
            'phone' => '0812'.fake()->numerify('########'),
            'city' => 'Surabaya',
            'sales_channel' => 'Instagram',
            'status' => AgentStatus::Pending,
        ];
    }

    public function active(string $level = 'silver', int $minOrderQty = 6): static
    {
        return $this->state(fn () => [
            'status' => AgentStatus::Active,
            'level' => $level,
            'min_order_qty' => $minOrderQty,
            'effective_from' => now()->subDay(),
            'status_changed_at' => now()->subDay(),
        ]);
    }

    public function status(AgentStatus $status): static
    {
        return $this->state(fn () => ['status' => $status]);
    }
}

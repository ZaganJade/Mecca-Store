<?php

namespace Database\Factories;

use App\Models\User;
use App\Modules\Inventory\Domain\StockOpname;
use App\Modules\Inventory\Domain\StockOpnameStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockOpname>
 */
class StockOpnameFactory extends Factory
{
    protected $model = StockOpname::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'OPN-'.fake()->unique()->numerify('########-####'),
            'status' => StockOpnameStatus::Draft,
            'notes' => null,
            'created_by' => User::factory()->admin(),
        ];
    }

    public function pendingApproval(): static
    {
        return $this->state(fn (): array => [
            'status' => StockOpnameStatus::PendingApproval,
            'submitted_at' => now(),
        ]);
    }

    public function applied(): static
    {
        return $this->state(fn (): array => [
            'status' => StockOpnameStatus::Applied,
            'submitted_at' => now(),
            'decided_at' => now(),
            'applied_at' => now(),
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (): array => [
            'status' => StockOpnameStatus::Rejected,
            'submitted_at' => now(),
            'decided_at' => now(),
            'decision_reason' => 'Selisih tidak wajar.',
        ]);
    }
}

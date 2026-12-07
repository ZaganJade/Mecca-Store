<?php

namespace Database\Factories;

use App\Models\User;
use App\Modules\Promotion\Domain\Campaign;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Campaign> */
class CampaignFactory extends Factory
{
    protected $model = Campaign::class;

    public function definition(): array
    {
        return [
            'code' => (string) Str::ulid(), 'name' => 'Fixture campaign',
            'source' => 'instagram', 'medium' => 'social', 'destination_path' => '/',
            'mode' => 'manual', 'idempotency_key' => (string) Str::uuid(),
            'created_by' => User::factory()->admin(),
        ];
    }
}

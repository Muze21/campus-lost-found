<?php

namespace Database\Factories;

use App\Models\Claim;
use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Claim>
 */
class ClaimFactory extends Factory
{
    protected $model = Claim::class;

    public function definition(): array
    {
        return [
            'report_id' => Report::factory()->found(),
            'user_id' => User::factory(),
            'status' => Claim::STATUS_PENDING,
            'description' => fake()->paragraph(),
        ];
    }

    public function approved(): static
    {
        return $this->state(['status' => Claim::STATUS_APPROVED]);
    }

    public function rejected(): static
    {
        return $this->state(['status' => Claim::STATUS_REJECTED]);
    }
}

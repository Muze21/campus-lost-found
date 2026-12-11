<?php

namespace Database\Factories;

use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Report>
 */
class ReportFactory extends Factory
{
    protected $model = Report::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'type' => fake()->randomElement(Report::TYPES),
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(2),
            'category' => fake()->randomElement(Report::CATEGORIES),
            'location' => fake()->randomElement([
                'Library Building', 'Student Union', 'Engineering Hall',
                'Science Center', 'Cafeteria', 'Gymnasium', 'Parking Lot A',
                'Dormitory B', 'Admin Building', 'Lecture Hall 101',
            ]),
            'contact_phone' => '0812' . fake()->numerify('########'),
            'date_occurred' => fake()->dateTimeBetween('-30 days', 'now'),
            'status' => Report::STATUS_OPEN,
            'is_anonymous' => false,
        ];
    }

    public function lost(): static
    {
        return $this->state(['type' => Report::TYPE_LOST]);
    }

    public function found(): static
    {
        return $this->state(['type' => Report::TYPE_FOUND]);
    }

    public function anonymous(): static
    {
        return $this->state([
            'user_id' => null,
            'is_anonymous' => true,
            'anonymous_token' => bin2hex(random_bytes(32)),
            'expires_at' => now()->addDays(30),
        ]);
    }

    public function open(): static
    {
        return $this->state(['status' => Report::STATUS_OPEN]);
    }

    public function claimed(): static
    {
        return $this->state(['status' => Report::STATUS_CLAIMED]);
    }

    public function resolved(): static
    {
        return $this->state(['status' => Report::STATUS_RESOLVED]);
    }

    public function closed(): static
    {
        return $this->state(['status' => Report::STATUS_CLOSED]);
    }

    public function withCategory(string $category): static
    {
        return $this->state(['category' => $category]);
    }

    public function withLocation(string $location): static
    {
        return $this->state(['location' => $location]);
    }

    public function expired(): static
    {
        return $this->state([
            'expires_at' => now()->subDay(),
        ]);
    }
}

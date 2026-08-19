<?php

namespace Database\Factories;

use App\Models\Report;
use App\Models\ReportMatch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ReportMatch>
 */
class ReportMatchFactory extends Factory
{
    protected $model = ReportMatch::class;

    public function definition(): array
    {
        return [
            'lost_report_id' => Report::factory()->lost(),
            'found_report_id' => Report::factory()->found(),
            'score' => fake()->numberBetween(10, 100),
            'explanation' => [
                ['signal' => 'category', 'score' => 25, 'max' => 25, 'reason' => 'Same category'],
                ['signal' => 'text', 'score' => 15, 'max' => 30, 'reason' => 'Some text overlap'],
            ],
            'status' => ReportMatch::STATUS_PENDING,
        ];
    }
}

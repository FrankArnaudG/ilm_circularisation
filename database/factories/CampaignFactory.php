<?php

namespace Database\Factories;

use App\Models\Campaign;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Campaign>
 */
class CampaignFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $cutoffDate = $this->faker->dateTimeBetween('-2 months', 'now');

        return [
            'period' => $cutoffDate->format('Y-m'),
            'cutoff_date' => $cutoffDate->format('Y-m-d'),
            'due_date' => (clone $cutoffDate)->modify('+15 days')->format('Y-m-d'),
            'tolerance_cents' => 5,
            'status' => 'draft',
        ];
    }
}

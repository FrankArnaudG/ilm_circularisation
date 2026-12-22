<?php

namespace Database\Factories;

use App\Models\CirculationLine;
use App\Models\CirculationRequest;
use App\Models\Entity;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CirculationLine>
 */
class CirculationLineFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'request_id' => CirculationRequest::factory(),
            'entity_id' => Entity::factory(),
            'book_balance_snapshot' => $this->faker->numberBetween(0, 1000000),
            'status' => 'NON_ENVOYE',
        ];
    }
}

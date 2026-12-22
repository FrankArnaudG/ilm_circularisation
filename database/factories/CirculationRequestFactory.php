<?php

namespace Database\Factories;

use App\Models\Campaign;
use App\Models\CirculationRequest;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CirculationRequest>
 */
class CirculationRequestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'campaign_id' => Campaign::factory(),
            'supplier_id' => Supplier::factory(),
            'token_hash' => hash('sha256', $this->faker->unique()->uuid()),
            'expires_at' => now()->addDays(30),
        ];
    }
}

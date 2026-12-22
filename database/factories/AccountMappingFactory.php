<?php

namespace Database\Factories;

use App\Models\AccountMapping;
use App\Models\Entity;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AccountMapping>
 */
class AccountMappingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'entity_id' => Entity::factory(),
            'account_code' => '401' . $this->faker->unique()->numerify('#########'),
            'account_label' => $this->faker->company(),
            'supplier_id' => Supplier::factory(),
        ];
    }
}

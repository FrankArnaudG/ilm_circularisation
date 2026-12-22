<?php

namespace Database\Factories;

use App\Models\BalanceImport;
use App\Models\BalanceLine;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BalanceLine>
 */
class BalanceLineFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'import_id' => BalanceImport::factory(),
            'account_code' => '401' . $this->faker->unique()->numerify('#########'),
            'label' => $this->faker->company(),
            'signed_balance' => $this->faker->numberBetween(0, 1000000),
            'prev_signed_balance' => null,
            'supplier_id' => null,
        ];
    }
}

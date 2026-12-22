<?php

namespace Database\Factories;

use App\Models\BalanceImport;
use App\Models\Entity;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BalanceImport>
 */
class BalanceImportFactory extends Factory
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
            'period' => $this->faker->date('Y-m'),
            'filename' => 'balance.csv',
            'imported_by' => User::factory(),
            'imported_at' => now(),
        ];
    }
}

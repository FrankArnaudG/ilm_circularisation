<?php

namespace Database\Factories;

use App\Models\Entity;
use App\Models\Supplier;
use App\Models\SupplierEntityAlias;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SupplierEntityAlias>
 */
class SupplierEntityAliasFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'supplier_id' => Supplier::factory(),
            'entity_id' => Entity::factory(),
            'name_at_supplier' => $this->faker->company(),
            'customer_account_at_supplier' => strtoupper($this->faker->bothify('???######')),
        ];
    }
}

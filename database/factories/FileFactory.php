<?php

namespace Database\Factories;

use App\Models\File;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<File>
 */
class FileFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'storage_key' => 'Circularisation/2025-12/'.$this->faker->uuid().'.pdf',
            'original_name' => 'releve.pdf',
            'normalized_name' => '2025-12_ENTITE_FOURNISSEUR.pdf',
            'mime' => 'application/pdf',
            'size' => $this->faker->numberBetween(1000, 2_000_000),
            'checksum' => hash('sha256', $this->faker->uuid()),
            'scan_status' => 'not_scanned',
        ];
    }
}

<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class EquipmentFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->randomElement([
            'Climatiseur industriel',
            'Compresseur d air',
            'Chariot élévateur',
            'Groupe électrogène',
            'Pompe hydraulique',
            'Convoyeur principal',
            'Serveur de production',
            'Imprimante 3D',
        ]);

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'description' => fake()->sentence(12),
        ];
    }
}

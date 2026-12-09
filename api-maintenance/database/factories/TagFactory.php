<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class TagFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->randomElement([
            'Électrique',
            'Mécanique',
            'Logiciel',
            'Sécurité',
            'Préventif',
            'Urgent',
            'Pièce de rechange',
            'Calibration',
        ]);

        return [
            'name' => $name,
            'slug' => Str::slug($name),
        ];
    }
}

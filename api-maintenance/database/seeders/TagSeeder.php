<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Tag;
use Illuminate\Support\Str;

class TagSeeder extends Seeder
{
    public function run(): void
    {
        $names = ['Électrique', 'Mécanique', 'Logiciel', 'Sécurité', 'Préventif', 'Urgent'];

        foreach ($names as $name) {
            Tag::create(['name' => $name, 'slug' => Str::slug($name)]);
        }
    }
}

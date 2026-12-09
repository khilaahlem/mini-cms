<?php

namespace Database\Seeders;

use App\Models\Equipment;
use App\Models\Intervention;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin Maintenance',
            'email' => 'admin@example.com',
        ]);

        $tech = User::factory()->create([
            'name' => 'Tech Maintenance',
            'email' => 'tech@example.com',
        ]);

        $this->call([
            EquipmentSeeder::class,
            TagSeeder::class,
        ]);

        $users = User::all();
        $equipment = Equipment::all();
        $tags = Tag::all();

        Intervention::factory(20)
            ->recycle($users)
            ->recycle($equipment)
            ->create()
            ->each(function (Intervention $intervention) use ($tags) {
                $intervention->tags()->attach($tags->random(rand(1, 3))->pluck('id'));
            });

        // A couple of clear cases for demo
        Intervention::factory()->urgent()->open()->create([
            'user_id' => $admin->id,
            'equipment_id' => $equipment->first()->id,
            'title' => 'Fuite d huile sur compresseur',
            'description' => 'Fuite importante détectée au niveau du joint principal.',
            'estimated_cost' => 350,
        ])->tags()->attach($tags->take(2)->pluck('id'));
    }
}

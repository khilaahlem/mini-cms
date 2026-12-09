<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Equipment;
use Illuminate\Support\Str;

class EquipmentSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['name' => 'Climatiseur industriel', 'description' => 'Système de climatisation de l\'atelier principal.'],
            ['name' => 'Compresseur d air', 'description' => 'Compresseur alimentant les outils pneumatiques.'],
            ['name' => 'Chariot élévateur', 'description' => 'Chariot élévateur électrique pour l\'entrepôt.'],
            ['name' => 'Groupe électrogène', 'description' => 'Groupe de secours pour les coupures de courant.'],
        ];

        foreach ($items as $item) {
            Equipment::create([
                'name' => $item['name'],
                'slug' => Str::slug($item['name']),
                'description' => $item['description'],
            ]);
        }
    }
}

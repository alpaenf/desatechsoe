<?php

namespace Database\Seeders;

use App\Models\MapLayer;
use App\Models\Village;
use Illuminate\Database\Seeder;

class PhaseFourSeeder extends Seeder
{
    public function run(): void
    {
        $village = Village::first();
        if (! $village) {
            return;
        }

        $layers = [
            ['slug' => 'fasilitas-umum', 'name' => 'Fasilitas Umum', 'color' => '#173B70', 'sort_order' => 1],
            ['slug' => 'pembangunan', 'name' => 'Pembangunan Desa', 'color' => '#2563EB', 'sort_order' => 2],
            ['slug' => 'umkm', 'name' => 'UMKM', 'color' => '#15803D', 'sort_order' => 3],
            ['slug' => 'wisata', 'name' => 'Wisata & Potensi', 'color' => '#B45309', 'sort_order' => 4],
        ];

        foreach ($layers as $layer) {
            MapLayer::withoutGlobalScope('village')->firstOrCreate(
                ['village_id' => $village->id, 'slug' => $layer['slug']],
                [
                    'name' => $layer['name'],
                    'color' => $layer['color'],
                    'is_public' => true,
                    'is_active' => true,
                    'sort_order' => $layer['sort_order'],
                ]
            );
        }
    }
}

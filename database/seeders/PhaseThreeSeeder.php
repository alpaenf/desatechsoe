<?php

namespace Database\Seeders;

use App\Models\Survey;
use App\Models\Village;
use Illuminate\Database\Seeder;

class PhaseThreeSeeder extends Seeder
{
    public function run(): void
    {
        $village = Village::first();
        if (! $village) {
            return;
        }

        Survey::withoutGlobalScope('village')->firstOrCreate(
            ['village_id' => $village->id, 'title' => 'Survei Kepuasan Pelayanan Kantor Desa'],
            [
                'description' => 'Sampaikan penilaian Anda terhadap kualitas pelayanan administrasi, kecepatan proses, dan keramahan petugas kantor desa.',
                'is_active' => true,
                'starts_at' => now()->startOfYear()->toDateString(),
            ]
        );
    }
}

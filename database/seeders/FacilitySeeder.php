<?php

namespace Database\Seeders;

use App\Models\Facility;
use Illuminate\Database\Seeder;

class FacilitySeeder extends Seeder
{
    public function run(): void
    {
        $facilities = [
            ['proyektor', 'Proyektor', 'projector'],
            ['smart-tv', 'Smart TV', 'tv'],
            ['ac', 'AC', 'snowflake'],
            ['papan-tulis', 'Papan tulis', 'presentation'],
            ['wifi', 'Wi-Fi', 'wifi'],
            ['stopkontak', 'Stopkontak', 'plug'],
            ['komputer', 'Komputer', 'monitor'],
            ['sound-system', 'Sound system', 'speaker'],
            ['mikrofon', 'Mikrofon', 'mic'],
        ];

        foreach ($facilities as [$code, $name, $icon]) {
            Facility::create(['code' => $code, 'name' => $name, 'icon' => $icon]);
        }
    }
}

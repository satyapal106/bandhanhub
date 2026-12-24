<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Disability;

class DisabilitySeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['name' => 'None', 'sort_order' => 1],
            ['name' => 'Physical Disability - Mild', 'sort_order' => 2],
            ['name' => 'Physical Disability - Moderate', 'sort_order' => 3],
            ['name' => 'Physical Disability - Severe', 'sort_order' => 4],
            ['name' => 'Hearing Impairment', 'sort_order' => 5],
            ['name' => 'Visual Impairment', 'sort_order' => 6],
            ['name' => 'Speech Impairment', 'sort_order' => 7],
            ['name' => 'Other Special Needs', 'sort_order' => 99]
        ];

        foreach ($items as $item) {
            Disability::firstOrCreate(['name' => $item['name']], $item);
        }
    }
}

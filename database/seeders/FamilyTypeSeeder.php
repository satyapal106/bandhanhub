<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\FamilyType;

class FamilyTypeSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['name' => 'Joint Family', 'sort_order' => 1],
            ['name' => 'Nuclear Family', 'sort_order' => 2],
            ['name' => 'Extended Family', 'sort_order' => 3],
            ['name' => 'Single Parent Family', 'sort_order' => 4],
            ['name' => 'Others', 'sort_order' => 99]
        ];

        foreach ($items as $item) {
            FamilyType::firstOrCreate(['name' => $item['name']], $item);
        }
    }
}
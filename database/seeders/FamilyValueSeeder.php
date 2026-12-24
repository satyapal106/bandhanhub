<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\FamilyValue;

class FamilyValueSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['name' => 'Orthodox', 'sort_order' => 1],
            ['name' => 'Traditional', 'sort_order' => 2],
            ['name' => 'Moderate', 'sort_order' => 3],
            ['name' => 'Liberal', 'sort_order' => 4],
            ['name' => 'Progressive', 'sort_order' => 5]
        ];

        foreach ($items as $item) {
            FamilyValue::firstOrCreate(['name' => $item['name']], $item);
        }
    }
}
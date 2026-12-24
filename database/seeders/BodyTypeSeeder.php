<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\BodyType;

class BodyTypeSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['name' => 'Slim', 'sort_order' => 1],
            ['name' => 'Athletic / Fit', 'sort_order' => 2],
            ['name' => 'Average', 'sort_order' => 3],
            ['name' => 'Heavy / Large', 'sort_order' => 4],
            ['name' => 'Muscular', 'sort_order' => 5],
            ['name' => 'Voluptuous', 'sort_order' => 6]
        ];

        foreach ($items as $item) {
            BodyType::firstOrCreate(['name' => $item['name']], $item);
        }
    }
}

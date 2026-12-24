<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\SkinTone;

class SkinToneSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['name' => 'Very Fair', 'sort_order' => 1],
            ['name' => 'Fair', 'sort_order' => 2],
            ['name' => 'Wheatish', 'sort_order' => 3],
            ['name' => 'Wheatish Brown', 'sort_order' => 4],
            ['name' => 'Dark / Dusky', 'sort_order' => 5]
        ];

        foreach ($items as $item) {
            SkinTone::firstOrCreate(['name' => $item['name']], $item);
        }
    }
}

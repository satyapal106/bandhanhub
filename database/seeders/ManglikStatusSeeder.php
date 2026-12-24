<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ManglikStatus;

class ManglikStatusSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['name' => 'Non-Manglik', 'sort_order' => 1],
            ['name' => 'Manglik', 'sort_order' => 2],
            ['name' => 'Anshik Manglik', 'sort_order' => 3],
            ['name' => 'Don\'t Know', 'sort_order' => 4]
        ];

        foreach ($items as $item) {
            ManglikStatus::firstOrCreate(['name' => $item['name']], $item);
        }
    }
}

<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\EmploymentType;

class EmploymentTypeSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['name' => 'Private Sector', 'sort_order' => 1],
            ['name' => 'Government / Public Sector', 'sort_order' => 2],
            ['name' => 'Business / Self-Employed', 'sort_order' => 3],
            ['name' => 'Defense', 'sort_order' => 4],
            ['name' => 'Not Working', 'sort_order' => 5]
        ];

        foreach ($items as $item) {
            EmploymentType::firstOrCreate(['name' => $item['name']], $item);
        }
    }
}
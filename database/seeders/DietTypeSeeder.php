<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\DietType;

class DietTypeSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['name' => 'Vegetarian', 'sort_order' => 1],
            ['name' => 'Non-Vegetarian', 'sort_order' => 2],
            ['name' => 'Eggetarian', 'sort_order' => 3],
            ['name' => 'Vegan', 'sort_order' => 4],
            ['name' => 'Jain Vegetarian', 'sort_order' => 5],
            ['name' => 'Strictly Vegetarian (No Onion/Garlic)', 'sort_order' => 6],
            ['name' => 'Halal Non-Vegetarian', 'sort_order' => 7]
        ];

        foreach ($items as $item) {
            DietType::firstOrCreate(['name' => $item['name']], $item);
        }
    }
}
<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Citizenship;

class CitizenshipSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['name' => 'Indian', 'sort_order' => 1],
            ['name' => 'American (USA)', 'sort_order' => 2],
            ['name' => 'British (UK)', 'sort_order' => 3],
            ['name' => 'Canadian', 'sort_order' => 4],
            ['name' => 'Australian', 'sort_order' => 5],
            ['name' => 'Emirati (UAE)', 'sort_order' => 6],
            ['name' => 'Saudi National', 'sort_order' => 7],
            ['name' => 'Singaporean', 'sort_order' => 8],
            ['name' => 'German', 'sort_order' => 9],
            ['name' => 'French', 'sort_order' => 10],
            ['name' => 'New Zealander', 'sort_order' => 11],
            ['name' => 'Other Foreign Citizen', 'sort_order' => 99]
        ];

        foreach ($items as $item) {
            Citizenship::firstOrCreate(['name' => $item['name']], $item);
        }
    }
}
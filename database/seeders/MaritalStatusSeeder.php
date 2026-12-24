<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\MaritalStatus;

class MaritalStatusSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['name' => 'Never Married', 'sort_order' => 1],
            ['name' => 'Divorced', 'sort_order' => 2],
            ['name' => 'Widowed', 'sort_order' => 3],
            ['name' => 'Awaiting Divorce', 'sort_order' => 4],
            ['name' => 'Annulled', 'sort_order' => 5],
            ['name' => 'Separated', 'sort_order' => 6]
        ];

        foreach ($items as $item) {
            MaritalStatus::firstOrCreate(['name' => $item['name']], $item);
        }
    }
}

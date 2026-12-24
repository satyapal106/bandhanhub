<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

use App\Models\Religion;

class ReligionSeeder extends Seeder
{
    public function run(): void
    {
        $religions = [
            ['name' => 'Hindu', 'sort_order' => 1],
            ['name' => 'Muslim', 'sort_order' => 2],
            ['name' => 'Christian', 'sort_order' => 3],
            ['name' => 'Sikh', 'sort_order' => 4],
            ['name' => 'Jain', 'sort_order' => 5],
            ['name' => 'Buddhist', 'sort_order' => 6],
            ['name' => 'Parsi', 'sort_order' => 7],
            ['name' => 'Jewish', 'sort_order' => 8],
            ['name' => 'Baha\'i', 'sort_order' => 9],
            ['name' => 'Spiritual', 'sort_order' => 10],
            ['name' => 'No Religion / Agnostic', 'sort_order' => 11],
            ['name' => 'Other', 'sort_order' => 99],
        ];

        foreach ($religions as $religion) {
            Religion::firstOrCreate(['name' => $religion['name']], $religion);
        }
    }
}

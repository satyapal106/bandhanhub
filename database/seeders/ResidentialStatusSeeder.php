<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ResidentialStatus;

class ResidentialStatusSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['name' => 'Citizen', 'sort_order' => 1],
            ['name' => 'Permanent Resident (PR)', 'sort_order' => 2],
            ['name' => 'Green Card Holder', 'sort_order' => 3],
            ['name' => 'Work Permit / Employment Visa', 'sort_order' => 4],
            ['name' => 'Student Visa', 'sort_order' => 5],
            ['name' => 'Temporary Resident / Long Term Visa', 'sort_order' => 6],
            ['name' => 'OCI (Overseas Citizen of India)', 'sort_order' => 7],
            ['name' => 'NRI (Non-Resident Indian)', 'sort_order' => 8]
        ];

        foreach ($items as $item) {
            ResidentialStatus::firstOrCreate(['name' => $item['name']], $item);
        }
    }
}
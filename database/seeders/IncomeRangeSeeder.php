<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\IncomeRange;

class IncomeRangeSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['name' => 'No Income', 'sort_order' => 1],
            ['name' => 'Under ₹2 Lakh', 'sort_order' => 2],
            ['name' => '₹2 Lakh - ₹5 Lakh', 'sort_order' => 3],
            ['name' => '₹5 Lakh - ₹10 Lakh', 'sort_order' => 4],
            ['name' => '₹10 Lakh - ₹15 Lakh', 'sort_order' => 5],
            ['name' => '₹15 Lakh - ₹25 Lakh', 'sort_order' => 6],
            ['name' => '₹25 Lakh - ₹50 Lakh', 'sort_order' => 7],
            ['name' => '₹50 Lakh - ₹75 Lakh', 'sort_order' => 8],
            ['name' => '₹75 Lakh - ₹1 Crore', 'sort_order' => 9],
            ['name' => '₹1 Crore - ₹2 Crore', 'sort_order' => 10],
            ['name' => 'Above ₹2 Crore', 'sort_order' => 11]
        ];

        foreach ($items as $item) {
            IncomeRange::firstOrCreate(['name' => $item['name']], $item);
        }
    }
}
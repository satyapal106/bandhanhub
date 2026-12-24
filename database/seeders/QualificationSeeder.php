<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Qualification;

class QualificationSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['name' => 'B.E. / B.Tech', 'sort_order' => 1],
            ['name' => 'M.E. / M.Tech', 'sort_order' => 2],
            ['name' => 'BCA', 'sort_order' => 3],
            ['name' => 'MCA', 'sort_order' => 4],
            ['name' => 'B.Sc', 'sort_order' => 5],
            ['name' => 'M.Sc', 'sort_order' => 6],
            ['name' => 'B.Com', 'sort_order' => 7],
            ['name' => 'M.Com', 'sort_order' => 8],
            ['name' => 'B.A.', 'sort_order' => 9],
            ['name' => 'M.A.', 'sort_order' => 10],
            ['name' => 'MBA / PGDM', 'sort_order' => 11],
            ['name' => 'BBA / BBM', 'sort_order' => 12],
            ['name' => 'MBBS', 'sort_order' => 13],
            ['name' => 'MD / MS', 'sort_order' => 14],
            ['name' => 'BDS', 'sort_order' => 15],
            ['name' => 'MDS', 'sort_order' => 16],
            ['name' => 'BAMS / BHMS', 'sort_order' => 17],
            ['name' => 'B.Pharm', 'sort_order' => 18],
            ['name' => 'M.Pharm', 'sort_order' => 19],
            ['name' => 'B.Arch', 'sort_order' => 20],
            ['name' => 'M.Arch', 'sort_order' => 21],
            ['name' => 'LLB', 'sort_order' => 22],
            ['name' => 'LLM', 'sort_order' => 23],
            ['name' => 'CA / CPA', 'sort_order' => 24],
            ['name' => 'CS (Company Secretary)', 'sort_order' => 25],
            ['name' => 'ICWA / CMA', 'sort_order' => 26],
            ['name' => 'B.Des / M.Des', 'sort_order' => 27],
            ['name' => 'B.Ed / M.Ed', 'sort_order' => 28],
            ['name' => 'Ph.D / Doctorate', 'sort_order' => 29],
            ['name' => 'Diploma / Polytechnic', 'sort_order' => 30],
            ['name' => 'High School / Higher Secondary', 'sort_order' => 31],
            ['name' => 'Other Degree', 'sort_order' => 99]
        ];

        foreach ($items as $item) {
            Qualification::firstOrCreate(['name' => $item['name']], $item);
        }
    }
}
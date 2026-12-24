<?php

namespace Database\Seeders;

use App\Models\FamilyStatus;
use Illuminate\Database\Seeder;

class FamilyStatusSeeder extends Seeder
{
    public function run(): void
    {
        $statuses = [
            ['name' => 'Middle Class', 'sort_order' => 1, 'is_active' => true],
            ['name' => 'Upper Middle Class', 'sort_order' => 2, 'is_active' => true],
            ['name' => 'High Class / Affluent', 'sort_order' => 3, 'is_active' => true],
            ['name' => 'Rich / Affluent', 'sort_order' => 4, 'is_active' => true],
            ['name' => 'Other', 'sort_order' => 5, 'is_active' => true],
        ];

        foreach ($statuses as $status) {
            FamilyStatus::updateOrCreate(
                ['name' => $status['name']],
                $status
            );
        }
    }
}

<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Weight;

class WeightSeeder extends Seeder
{
    public function run(): void
    {
        $sortOrder = 1;

        for ($w = 35; $w <= 150; $w++) {
            $name = "{$w} kg";
            Weight::updateOrCreate(
                ['name' => $name],
                ['sort_order' => $w, 'is_active' => true]
            );
        }

        // Also normalize any existing Weight records with missing or wrong sort_order
        $all = Weight::all();
        foreach ($all as $weight) {
            if (preg_match('/(\d+)/', $weight->name, $m)) {
                $weight->update(['sort_order' => (int)$m[1]]);
            }
        }
    }
}

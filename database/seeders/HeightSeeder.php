<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Height;

class HeightSeeder extends Seeder
{
    public function run(): void
    {
        $sortOrder = 1;

        for ($ft = 4; $ft <= 6; $ft++) {
            for ($in = 0; $in <= 11; $in++) {
                $name = "{$ft}ft {$in}in";
                Height::updateOrCreate(
                    ['name' => $name],
                    ['sort_order' => $sortOrder++, 'is_active' => true]
                );
            }
        }

        Height::updateOrCreate(
            ['name' => '7ft 0in'],
            ['sort_order' => $sortOrder++, 'is_active' => true]
        );

        // Also normalize any existing Height records with missing or wrong sort_order
        $all = Height::all();
        foreach ($all as $h) {
            if (preg_match('/(\d+)\s*ft\s*(\d+)\s*in/i', $h->name, $m)) {
                $totalInches = ((int)$m[1] * 12) + (int)$m[2];
                $h->update(['sort_order' => $totalInches]);
            }
        }
    }
}

<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\MotherTongue;

class MotherTongueSeeder extends Seeder
{
    public function run(): void
    {
        MotherTongue::query()->update(['is_active' => false, 'sort_order' => 999]);

        $languages = [
            'Hindi',
            'Bhojpuri',
            'Awadhi',
            'Urdu',
            'English',
            'Bengali',
            'Gujarati',
            'Marathi',
            'Punjabi',
            'Tamil',
            'Telugu',
            'Kannada',
            'Malayalam',
            'Odia',
            'Assamese',
            'Maithili',
            'Rajasthani',
            'Haryanvi',
            'Nepali',
            'Sindhi',
            'Konkani',
            'Kashmiri',
            'Other'
        ];

        foreach ($languages as $index => $name) {
            MotherTongue::updateOrCreate(
                ['name' => $name],
                [
                    'name'       => $name,
                    'sort_order' => $index + 1,
                    'is_active'  => true,
                ]
            );
        }
    }
}
<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Language;

class LanguageSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['name' => 'English', 'sort_order' => 1],
            ['name' => 'Hindi', 'sort_order' => 2],
            ['name' => 'Bengali', 'sort_order' => 3],
            ['name' => 'Marathi', 'sort_order' => 4],
            ['name' => 'Telugu', 'sort_order' => 5],
            ['name' => 'Tamil', 'sort_order' => 6],
            ['name' => 'Gujarati', 'sort_order' => 7],
            ['name' => 'Urdu', 'sort_order' => 8],
            ['name' => 'Kannada', 'sort_order' => 9],
            ['name' => 'Odia', 'sort_order' => 10],
            ['name' => 'Malayalam', 'sort_order' => 11],
            ['name' => 'Punjabi', 'sort_order' => 12],
            ['name' => 'Assamese', 'sort_order' => 13],
            ['name' => 'Spanish', 'sort_order' => 14],
            ['name' => 'French', 'sort_order' => 15],
            ['name' => 'German', 'sort_order' => 16],
            ['name' => 'Mandarin Chinese', 'sort_order' => 17],
            ['name' => 'Arabic', 'sort_order' => 18],
            ['name' => 'Russian', 'sort_order' => 19],
            ['name' => 'Portuguese', 'sort_order' => 20],
            ['name' => 'Italian', 'sort_order' => 21],
            ['name' => 'Japanese', 'sort_order' => 22],
            ['name' => 'Korean', 'sort_order' => 23],
            ['name' => 'Persian', 'sort_order' => 24]
        ];

        foreach ($items as $item) {
            Language::firstOrCreate(['name' => $item['name']], $item);
        }
    }
}
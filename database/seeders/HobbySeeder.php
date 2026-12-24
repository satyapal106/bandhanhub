<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Hobby;

class HobbySeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['name' => 'Reading',                       'sort_order' => 1,  'is_active' => true],
            ['name' => 'Music',                         'sort_order' => 2,  'is_active' => true],
            ['name' => 'Cooking',                       'sort_order' => 3,  'is_active' => true],
            ['name' => 'Traveling',                     'sort_order' => 4,  'is_active' => true],
            ['name' => 'Photography',                   'sort_order' => 5,  'is_active' => true],
            ['name' => 'Dancing',                       'sort_order' => 6,  'is_active' => true],
            ['name' => 'Painting & Sketching',          'sort_order' => 7,  'is_active' => true],
            ['name' => 'Writing',                       'sort_order' => 8,  'is_active' => true],
            ['name' => 'Gaming',                        'sort_order' => 9,  'is_active' => true],
            ['name' => 'Sports',                        'sort_order' => 10, 'is_active' => true],
            ['name' => 'Fitness & Gym',                 'sort_order' => 11, 'is_active' => true],
            ['name' => 'Yoga & Meditation',             'sort_order' => 12, 'is_active' => true],
            ['name' => 'Swimming',                      'sort_order' => 13, 'is_active' => true],
            ['name' => 'Gardening',                     'sort_order' => 14, 'is_active' => true],
            ['name' => 'Crafting & DIY',                'sort_order' => 15, 'is_active' => true],
            ['name' => 'Fashion & Styling',             'sort_order' => 16, 'is_active' => true],
            ['name' => 'Watching Movies & Series',      'sort_order' => 17, 'is_active' => true],
            ['name' => 'Playing Musical Instruments',   'sort_order' => 18, 'is_active' => true],
            ['name' => 'Pets & Animal Care',            'sort_order' => 19, 'is_active' => true],
            ['name' => 'Trekking & Camping',            'sort_order' => 20, 'is_active' => true],
            ['name' => 'Volunteering & Social Work',    'sort_order' => 21, 'is_active' => true],
            ['name' => 'Shopping',                      'sort_order' => 22, 'is_active' => true],
            ['name' => 'Technology',                    'sort_order' => 23, 'is_active' => true],
            ['name' => 'Learning New Things',           'sort_order' => 24, 'is_active' => true],
            ['name' => 'Astronomy & Stargazing',        'sort_order' => 25, 'is_active' => true],
        ];

        foreach ($items as $item) {
            Hobby::updateOrCreate(['name' => $item['name']], $item);
        }
    }
}
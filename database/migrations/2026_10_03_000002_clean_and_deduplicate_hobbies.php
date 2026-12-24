<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Models\Hobby;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('hobbies')) {
            return;
        }

        // 1. Map near-duplicates to Canonical Names
        $duplicateMapping = [
            'Reading & Literature'         => 'Reading',
            'Traveling & Exploring'        => 'Traveling',
            'Cooking & Culinary Arts'      => 'Cooking',
            'Sports & Athletics'           => 'Sports',
            'Fitness'                      => 'Fitness & Gym',
            'Listening to Music'           => 'Music',
            'Painting'                     => 'Painting & Sketching',
            'Gaming (Video & Board Games)' => 'Gaming',
            'Gardening & Plants'           => 'Gardening',
            'Watching Movies & OTT Series' => 'Watching Movies & Series',
            'Writing & Blogging'           => 'Writing',
            'Crafting & DIY Projects'      => 'Crafting & DIY',
            'Outdoor Trekking & Camping'   => 'Trekking & Camping',
            'Swimming & Water Sports'      => 'Swimming',
        ];

        // 2. Migrate existing text references in profiles.hobbies
        if (Schema::hasTable('profiles') && Schema::hasColumn('profiles', 'hobbies')) {
            foreach ($duplicateMapping as $oldName => $canonicalName) {
                DB::table('profiles')
                    ->where('hobbies', 'like', "%{$oldName}%")
                    ->get(['id', 'hobbies'])
                    ->each(function ($profile) use ($oldName, $canonicalName) {
                        $updatedHobbies = str_replace($oldName, $canonicalName, $profile->hobbies);
                        DB::table('profiles')
                            ->where('id', $profile->id)
                            ->update(['hobbies' => $updatedHobbies]);
                    });
            }
        }

        // 3. Define the 25 Canonical Hobbies with sequential sort_order
        $canonicalHobbies = [
            ['name' => 'Reading',                       'sort_order' => 1],
            ['name' => 'Music',                         'sort_order' => 2],
            ['name' => 'Cooking',                       'sort_order' => 3],
            ['name' => 'Traveling',                     'sort_order' => 4],
            ['name' => 'Photography',                   'sort_order' => 5],
            ['name' => 'Dancing',                       'sort_order' => 6],
            ['name' => 'Painting & Sketching',          'sort_order' => 7],
            ['name' => 'Writing',                       'sort_order' => 8],
            ['name' => 'Gaming',                        'sort_order' => 9],
            ['name' => 'Sports',                        'sort_order' => 10],
            ['name' => 'Fitness & Gym',                 'sort_order' => 11],
            ['name' => 'Yoga & Meditation',             'sort_order' => 12],
            ['name' => 'Swimming',                      'sort_order' => 13],
            ['name' => 'Gardening',                     'sort_order' => 14],
            ['name' => 'Crafting & DIY',                'sort_order' => 15],
            ['name' => 'Fashion & Styling',             'sort_order' => 16],
            ['name' => 'Watching Movies & Series',      'sort_order' => 17],
            ['name' => 'Playing Musical Instruments',   'sort_order' => 18],
            ['name' => 'Pets & Animal Care',            'sort_order' => 19],
            ['name' => 'Trekking & Camping',            'sort_order' => 20],
            ['name' => 'Volunteering & Social Work',    'sort_order' => 21],
            ['name' => 'Shopping',                      'sort_order' => 22],
            ['name' => 'Technology',                    'sort_order' => 23],
            ['name' => 'Learning New Things',           'sort_order' => 24],
            ['name' => 'Astronomy & Stargazing',        'sort_order' => 25],
        ];

        // 4. Update / Insert canonical items and handle renames
        $canonicalNames = array_column($canonicalHobbies, 'name');

        // Handle explicit renames in DB table
        $renames = [
            'Watching Movies & OTT Series' => 'Watching Movies & Series',
            'Writing & Blogging'           => 'Writing',
            'Crafting & DIY Projects'      => 'Crafting & DIY',
            'Outdoor Trekking & Camping'   => 'Trekking & Camping',
            'Swimming & Water Sports'      => 'Swimming',
        ];

        foreach ($renames as $old => $new) {
            DB::table('hobbies')
                ->where('name', $old)
                ->update(['name' => $new]);
        }

        foreach ($canonicalHobbies as $item) {
            $hobby = DB::table('hobbies')->where('name', $item['name'])->first();
            if ($hobby) {
                DB::table('hobbies')->where('id', $hobby->id)->update([
                    'is_active'  => true,
                    'sort_order' => $item['sort_order'],
                    'deleted_at' => null,
                ]);
            } else {
                DB::table('hobbies')->insert([
                    'name'       => $item['name'],
                    'is_active'  => true,
                    'sort_order' => $item['sort_order'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        // 5. Deactivate & Soft Delete any remaining non-canonical duplicates
        DB::table('hobbies')
            ->whereNotIn('name', $canonicalNames)
            ->update([
                'is_active'  => false,
                'deleted_at' => now(),
            ]);
    }

    public function down(): void
    {
        // Revert logically by reactivating records if needed
    }
};

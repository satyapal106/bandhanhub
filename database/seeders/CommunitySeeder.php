<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Religion;
use App\Models\Community;

class CommunitySeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            'Hindu' => [
                'Brahmin', 'Brahmin - Kanyakubj', 'Brahmin - Gaur', 'Brahmin - Saraswat', 'Brahmin - Maithil', 
                'Brahmin - Iyer', 'Brahmin - Iyengar', 'Brahmin - Namboodiri', 'Brahmin - Deshastha',
                'Rajput', 'Kayastha', 'Agarwal', 'Yadav', 'Jat', 'Bania', 'Gupta', 'Khatri', 'Arora',
                'Maratha', 'Patel', 'Patidar', 'Vania', 'Lingayat', 'Vokaliga', 'Reddy', 'Kamma',
                'Naidu', 'Nair', 'Ezhava', 'Gounder', 'Vanniyar', 'Thevar', 'Mudaliar', 'Chettiar',
                'Viswakarma', 'Kurmi', 'Kushwaha', 'Lodhi', 'Saini', 'Mahajan', 'Maheshwari',
                'Oswal', 'Khandelwal', 'Sonar / Swarnakar', 'Teli', 'Jaiswal', 'Chaurasia', 'Bhatt'
            ],
            'Muslim' => [
                'Sunni', 'Shia', 'Ansari', 'Syed', 'Sheikh', 'Pathan / Pashtun', 'Hanafi', 'Shafi\'i',
                'Bohra', 'Khoja', 'Qureshi', 'Siddiqui', 'Farooqui', 'Khan', 'Memon', 'Malik', 'Rayeen',
                'Decani', 'Arain', 'Choudhary', 'Jat Muslim', 'Rajput Muslim', 'Lebbai', 'Rowther'
            ],
            'Christian' => [
                'Roman Catholic', 'Protestant', 'Syrian Catholic', 'Knanaya', 'Pentecostal', 'Church of South India (CSI)',
                'Church of North India (CNI)', 'Methodist', 'Baptist', 'Presbyterian', 'Lutheran', 'Anglican',
                'Seventh-day Adventist', 'Orthodox', 'Marthoma', 'Latin Catholic', 'Jacobite'
            ],
            'Sikh' => [
                'Jat Sikh', 'Khatri Sikh', 'Arora Sikh', 'Ramgharia', 'Saini Sikh', 'Kamboj Sikh',
                'Lubana', 'Ravidasia', 'Gursikh', 'Clean Shaven', 'Ahluwalia', 'Bhatia'
            ],
            'Jain' => [
                'Digambar', 'Shwetambar', 'Oswal', 'Khandelwal', 'Porwal', 'Agarwal Jain',
                'Parwar', 'Jaiswal Jain', 'Sthanakvasi', 'Terapanthi'
            ],
            'Buddhist' => [
                'Mahayana', 'Theravada', 'Vajrayana / Tibetan', 'Navayana / Neo-Buddhist', 'Nichiren', 'Zen'
            ],
            'Parsi' => [
                'Parsi', 'Irani'
            ],
            'Jewish' => [
                'Bene Israel', 'Cochin Jewish', 'Baghdadi Jewish', 'Ashkenazi', 'Sephardic'
            ],
            'Other' => [
                'Other Community'
            ]
        ];

        foreach ($data as $religionName => $communities) {
            $religion = Religion::firstOrCreate(['name' => $religionName]);
            foreach ($communities as $index => $communityName) {
                Community::firstOrCreate(
                    [
                        'religion_id' => $religion->id,
                        'name' => $communityName,
                    ],
                    [
                        'sort_order' => $index + 1,
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}

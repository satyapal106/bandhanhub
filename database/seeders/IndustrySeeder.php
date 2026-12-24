<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Industry;

class IndustrySeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['name' => 'Information Technology & Software', 'sort_order' => 1],
            ['name' => 'Banking, Financial Services & Insurance (BFSI)', 'sort_order' => 2],
            ['name' => 'Healthcare & Pharmaceuticals', 'sort_order' => 3],
            ['name' => 'Education & E-Learning', 'sort_order' => 4],
            ['name' => 'Engineering & Manufacturing', 'sort_order' => 5],
            ['name' => 'Automotive & Mobility', 'sort_order' => 6],
            ['name' => 'Aerospace & Defense', 'sort_order' => 7],
            ['name' => 'Real Estate & Construction', 'sort_order' => 8],
            ['name' => 'Retail & E-commerce', 'sort_order' => 9],
            ['name' => 'Media, Entertainment & Advertising', 'sort_order' => 10],
            ['name' => 'Telecommunications & Internet', 'sort_order' => 11],
            ['name' => 'Government & Public Administration', 'sort_order' => 12],
            ['name' => 'Law & Legal Services', 'sort_order' => 13],
            ['name' => 'Hospitality, Tourism & Travel', 'sort_order' => 14],
            ['name' => 'Energy, Oil & Renewable Power', 'sort_order' => 15],
            ['name' => 'Agriculture & Agrotech', 'sort_order' => 16],
            ['name' => 'Transport, Logistics & Supply Chain', 'sort_order' => 17],
            ['name' => 'Textile, Apparel & Fashion', 'sort_order' => 18],
            ['name' => 'FMCG & Consumer Durables', 'sort_order' => 19],
            ['name' => 'Consulting & Professional Services', 'sort_order' => 20],
            ['name' => 'Non-Profit, NGO & Social Services', 'sort_order' => 21],
            ['name' => 'Other Industry', 'sort_order' => 99]
        ];

        foreach ($items as $item) {
            Industry::firstOrCreate(['name' => $item['name']], $item);
        }
    }
}
<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            ReligionSeeder::class,
            CommunitySeeder::class,
            MotherTongueSeeder::class,
            LanguageSeeder::class,
            LocationDataSeeder::class,
            HeightSeeder::class,
            WeightSeeder::class,
            MaritalStatusSeeder::class,
            QualificationSeeder::class,
            EducationFieldSeeder::class,
            OccupationSeeder::class,
            IndustrySeeder::class,
            EmploymentTypeSeeder::class,
            IncomeRangeSeeder::class,
            DietTypeSeeder::class,
            FamilyTypeSeeder::class,
            FamilyValueSeeder::class,
            FamilyStatusSeeder::class,
            BodyTypeSeeder::class,
            SkinToneSeeder::class,
            DisabilitySeeder::class,
            ManglikStatusSeeder::class,
            ResidentialStatusSeeder::class,
            CitizenshipSeeder::class,
            HobbySeeder::class,
            DemoSeeder::class,
        ]);
    }
}

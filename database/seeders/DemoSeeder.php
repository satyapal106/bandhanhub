<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Profile;
use App\Models\FamilyDetail;
use App\Models\HoroscopeDetail;
use App\Models\PartnerPreference;
use App\Models\Subscription;
use App\Models\Interest;
use App\Models\Favorite;
use App\Models\ProfileVisitor;
use App\Models\UserNotification;
use App\Models\Photo;
use App\Models\SuccessStory;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;
use Faker\Factory as Faker;

class DemoSeeder extends Seeder
{
    public function run()
    {
        $faker = Faker::create('en_IN');

        // 1. Admin User
        $admin = User::updateOrCreate(
            ['email' => 'admin@bandhanhub.in'],
            [
                'name' => 'Super Admin',
                'password' => '12345678',
                'role' => 'admin',
                'gender' => 'male',
                'is_active' => true,
                'status' => 'active',
                'verification_status' => \App\Enums\VerificationStatus::VERIFIED,
                'is_verified_profile' => true,
                'is_fake' => false,
            ]
        );
        if (\Spatie\Permission\Models\Role::where('name', 'Super Admin')->exists()) {
            $admin->assignRole('Super Admin');
        }

        // Define options for profiles
        $religions = ['Hindu', 'Muslim', 'Christian', 'Sikh', 'Jain', 'Buddhist', 'Parsi', 'Other'];
        $marital_statuses = ['Never Married', 'Divorced', 'Widowed', 'Awaiting Divorce'];
        $educations = ['B.Tech', 'M.Tech', 'MBA', 'BDS', 'MBBS', 'B.A', 'B.Com', 'M.A', 'Ph.D'];
        $professions = ['Software Engineer', 'Doctor', 'Teacher', 'Business', 'Banker', 'Civil Services', 'Designer', 'Lawyer'];
        $incomes = ['0 - 3 Lakhs', '3 - 5 Lakhs', '5 - 10 Lakhs', '10 - 20 Lakhs', '20+ Lakhs'];
        $complexions = ['Very Fair', 'Fair', 'Wheatish', 'Dark'];
        $body_types = ['Slim', 'Average', 'Athletic', 'Heavy'];

        // 2. Male Profiles (20)
        $males = [];
        for ($i = 1; $i <= 20; $i++) {
            $groomPhotoIndex = ($i % 2 === 0) ? '2' : '1';
            $user = User::updateOrCreate(
                ['email' => "male{$i}@example.com"],
                [
                    'name' => $faker->firstNameMale . ' ' . $faker->lastName,
                    'phone' => $faker->numerify('9#########'),
                    'password' => 'password123',
                    'role' => 'user',
                    'gender' => 'male',
                    'is_active' => true,
                    'status' => 'active',
                    'verification_status' => \App\Enums\VerificationStatus::VERIFIED,
                    'is_verified_profile' => true,
                    'is_fake' => false,
                    'profile_photo' => "assets/images/sample-profiles/groom_{$groomPhotoIndex}.jpg",
                ]
            );
            $males[] = $user;
            $this->createRelatedData($user, $faker, $religions, $marital_statuses, $educations, $professions, $incomes, $complexions, $body_types);
        }

        // 3. Female Profiles (20)
        $females = [];
        for ($i = 1; $i <= 20; $i++) {
            $bridePhotoIndex = ($i % 2 === 0) ? '2' : '1';
            $user = User::updateOrCreate(
                ['email' => "female{$i}@example.com"],
                [
                    'name' => $faker->firstNameFemale . ' ' . $faker->lastName,
                    'phone' => $faker->numerify('8#########'),
                    'password' => 'password123',
                    'role' => 'user',
                    'gender' => 'female',
                    'is_active' => true,
                    'status' => 'active',
                    'verification_status' => \App\Enums\VerificationStatus::VERIFIED,
                    'is_verified_profile' => true,
                    'is_fake' => false,
                    'profile_photo' => "assets/images/sample-profiles/bride_{$bridePhotoIndex}.jpg",
                ]
            );
            $females[] = $user;
            $this->createRelatedData($user, $faker, $religions, $marital_statuses, $educations, $professions, $incomes, $complexions, $body_types);
        }

        $allUsers = array_merge($males, $females);

        // 4. Generate Interactions
        foreach ($allUsers as $user) {
            
            // Randomly select targets of opposite gender
            $targets = in_array($user->gender, ['male', 'man']) ? $females : $males;
            shuffle($targets);
            
            // Favorites
            for ($j = 0; $j < min(count($targets), rand(1, 5)); $j++) {
                Favorite::firstOrCreate([
                    'user_id' => $user->id,
                    'favorite_user_id' => $targets[$j]->id
                ]);
            }

            // Profile Visitors
            for ($j = 0; $j < min(count($targets), rand(2, 6)); $j++) {
                ProfileVisitor::firstOrCreate([
                    'profile_owner_id' => $user->id,
                    'visitor_id' => $targets[$j]->id
                ], [
                    'visited_at' => $faker->dateTimeBetween('-30 days', 'now')
                ]);
            }

            // Interests
            for ($j = 0; $j < min(count($targets), rand(1, 4)); $j++) {
                Interest::firstOrCreate([
                    'sender_id' => $user->id,
                    'receiver_id' => $targets[$j]->id,
                ], [
                    'status' => $faker->randomElement(['pending', 'accepted', 'rejected']),
                    'message' => $faker->boolean(50) ? "Hi, I really liked your profile. Let's connect!" : null,
                ]);
            }
            
            // Notifications
            for ($j = 0; $j < rand(1, 3); $j++) {
                UserNotification::create([
                    'user_id' => $user->id,
                    'type' => 'system',
                    'title' => 'Welcome to BandhanHub',
                    'message' => 'Thank you for completing your profile.',
                    'read_at' => $faker->boolean(80) ? now() : null
                ]);
            }
        }

        // 5. Success Stories
        if (count($males) >= 3 && count($females) >= 3) {
            for($i = 0; $i < 3; $i++) {
                SuccessStory::firstOrCreate([
                    'user_one_id' => $males[$i]->id,
                    'user_two_id' => $females[$i]->id,
                ], [
                    'title' => $males[$i]->name . ' & ' . $females[$i]->name,
                    'marriage_date' => $faker->dateTimeBetween('-2 years', 'now')->format('Y-m-d'),
                    'story' => "We found each other on BandhanHub and it was an instant connection. " . $faker->paragraph,
                    'couple_photo' => "https://picsum.photos/seed/story{$i}/800/500",
                    'is_featured' => true,
                ]);
            }
        }
    }

    private function createRelatedData($user, $faker, $religions, $marital_statuses, $educations, $professions, $incomes, $complexions, $body_types)
    {
        $plan = $faker->randomElement(['free', 'free', 'gold', 'platinum']);
        $isPremium = $plan !== 'free';

        // Profile
        Profile::updateOrCreate(
            ['user_id' => $user->id],
            [
                'date_of_birth' => $faker->dateTimeBetween('-35 years', '-22 years')->format('Y-m-d'),
                'bio' => $faker->paragraph,
                'religion' => $faker->randomElement($religions),
                'community_id' => \App\Models\Community::inRandomOrder()->value('id'),
                'mother_tongue' => $faker->randomElement(['Hindi', 'Bengali', 'Marathi', 'Telugu', 'Tamil', 'Gujarati', 'Urdu', 'Punjabi']),
                'marital_status' => $faker->randomElement($marital_statuses),
                'height' => $faker->randomElement(['5ft 2in', '5ft 4in', '5ft 6in', '5ft 8in', '5ft 10in', '6ft 0in']),
                'complexion' => $faker->randomElement($complexions),
                'body_type' => $faker->randomElement($body_types),
                'diet' => $faker->randomElement(['Vegetarian', 'Non-Vegetarian', 'Eggetarian']),
                'smoking' => $faker->randomElement(['No', 'Yes', 'Occasionally']),
                'drinking' => $faker->randomElement(['No', 'Yes', 'Occasionally']),
                'education_level' => $faker->randomElement($educations),
                'profession' => $faker->randomElement($professions),
                'annual_income' => $faker->randomElement($incomes),
                'city' => $faker->city,
                'state' => $faker->state,
                'country' => 'India',
                'is_premium' => $isPremium,
                'profile_completion' => rand(85, 100),
            ]
        );

        // Family
        FamilyDetail::updateOrCreate(
            ['user_id' => $user->id],
            [
                'father_name' => $faker->firstNameMale . ' ' . $faker->lastName,
                'father_occupation' => $faker->jobTitle,
                'mother_name' => $faker->firstNameFemale . ' ' . $faker->lastName,
                'mother_occupation' => 'Homemaker',
                'brothers_count' => rand(0, 2),
                'sisters_count' => rand(0, 2),
                'family_type' => $faker->randomElement(['Nuclear', 'Joint']),
                'family_values' => $faker->randomElement(['Orthodox', 'Traditional', 'Moderate', 'Liberal']),
                'family_status' => $faker->randomElement(['Middle Class', 'Upper Middle Class', 'Rich', 'Affluent']),
                'family_about' => $faker->paragraph,
            ]
        );

        // Horoscope
        HoroscopeDetail::updateOrCreate(
            ['user_id' => $user->id],
            [
                'rashi' => $faker->randomElement(['Mesh (Aries)', 'Vrishabh (Taurus)', 'Mithun (Gemini)', 'Kark (Cancer)', 'Simha (Leo)', 'Kanya (Virgo)', 'Tula (Libra)', 'Vrishchik (Scorpio)', 'Dhanu (Sagittarius)', 'Makar (Capricorn)', 'Kumbh (Aquarius)', 'Meen (Pisces)']),
                'nakshatra' => $faker->randomElement(['Ashwini', 'Bharani', 'Krittika', 'Rohini', 'Mrigashira', 'Pushya', 'Magha', 'Hasta', 'Swati', 'Revati']),
                'manglik' => $faker->randomElement(['No', 'Yes', 'Anshik Manglik']),
                'gotra' => $faker->randomElement(['Bhardwaj', 'Kashyap', 'Vashishtha', 'Garg', 'Gautam', 'Sandilya', 'Koushik', 'Parashar']),
                'birth_time' => '08:30 AM',
                'birth_place' => $faker->city,
            ]
        );

        // Partner Preference
        PartnerPreference::updateOrCreate(
            ['user_id' => $user->id],
            [
                'religion' => 'Any',
                'marital_status' => 'Never Married',
                'education' => 'Any',
                'profession' => 'Any',
                'diet' => 'Any',
                'annual_income' => 'Any',
            ]
        );

        // Photos
        if ($user->photos()->count() === 0) {
            for ($i = 0; $i < rand(1, 3); $i++) {
                Photo::create([
                    'user_id' => $user->id,
                    'path' => "https://picsum.photos/seed/{$user->id}_{$i}/400/500",
                    'is_primary' => $i === 0,
                    'is_approved' => true
                ]);
            }
        }

        // Subscriptions
        if (!$user->subscriptions()->exists()) {
            if ($isPremium) {
                Subscription::create([
                    'user_id' => $user->id,
                    'plan' => $plan,
                    'amount' => $plan === 'gold' ? 2999 : 4999,
                    'amount_paise' => $plan === 'gold' ? 299900 : 499900,
                    'currency' => 'INR',
                    'billing_cycle' => 'yearly',
                    'status' => 'active',
                    'payment_status' => 'paid',
                    'starts_at' => now()->subDays(rand(1, 30)),
                    'expires_at' => now()->addDays(365),
                    'payment_gateway' => 'manual',
                    'gateway_order_id' => 'DEMO_' . strtoupper($faker->bothify('?????#####'))
                ]);
            }
        }
    }
}

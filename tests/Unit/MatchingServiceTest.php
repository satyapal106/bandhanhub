<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\User;
use App\Models\Profile;
use App\Models\PartnerPreference;
use App\Models\FamilyDetail;
use App\Services\MatchingService;
use App\Enums\PreferencePriority;

class MatchingServiceTest extends TestCase
{
    private MatchingService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new MatchingService();
    }

    // 1. Same gender
    public function test_1_same_gender_returns_zero_score_and_ineligible_reason()
    {
        $u1 = new User(['id' => 1, 'gender' => 'Male']);
        $u2 = new User(['id' => 2, 'gender' => 'Male']);
        $res = $this->service->evaluateMatch($u1, $u2);
        $this->assertEquals(0, $res['score']);
        $this->assertTrue($res['must_have_failed']);
        $this->assertFalse($res['is_mutual']);
        $this->assertContains('Same Gender (Ineligible)', $res['reasons']);
    }

    // 2. Opposite/compatible gender
    public function test_2_opposite_gender_allows_match()
    {
        $u1 = new User(['id' => 1, 'gender' => 'Male']);
        $u2 = new User(['id' => 2, 'gender' => 'Female']);
        $u2->setRelation('profile', new Profile(['user_id' => 2, 'date_of_birth' => '1995-01-01']));
        $res = $this->service->evaluateMatch($u1, $u2);
        $this->assertGreaterThan(0, $res['score']);
    }

    // 3. Age match
    public function test_3_age_match()
    {
        $u1 = new User(['id' => 1, 'gender' => 'Male']);
        $pref = new PartnerPreference(['age_min' => 25, 'age_max' => 30]);
        $u1->setRelation('partnerPreference', $pref);
        $u2 = new User(['id' => 2, 'gender' => 'Female']);
        $u2->setRelation('profile', new Profile(['date_of_birth' => now()->subYears(27)->format('Y-m-d')]));
        $res = $this->service->evaluateOneWay($u1, $u2);
        $this->assertContains('age', $res['matched']);
    }

    // 4. Age mismatch
    public function test_4_age_mismatch()
    {
        $u1 = new User(['id' => 1, 'gender' => 'Male']);
        $pref = new PartnerPreference(['age_min' => 25, 'age_max' => 30]);
        $u1->setRelation('partnerPreference', $pref);
        $u2 = new User(['id' => 2, 'gender' => 'Female']);
        $u2->setRelation('profile', new Profile(['date_of_birth' => now()->subYears(35)->format('Y-m-d')]));
        $res = $this->service->evaluateOneWay($u1, $u2);
        $this->assertContains('age', $res['unmatched']);
    }

    // 5. Age must-have failure
    public function test_5_age_must_have_failure()
    {
        $u1 = new User(['id' => 1, 'gender' => 'Male']);
        $pref = new PartnerPreference([
            'age_min' => 25, 'age_max' => 30,
            'priorities' => ['age' => PreferencePriority::MUST_HAVE->value]
        ]);
        $u1->setRelation('partnerPreference', $pref);
        $u2 = new User(['id' => 2, 'gender' => 'Female']);
        $u2->setRelation('profile', new Profile(['date_of_birth' => now()->subYears(40)->format('Y-m-d')]));
        $res = $this->service->evaluateOneWay($u1, $u2);
        $this->assertTrue($res['must_have_failed']);
    }

    // 6. Height match
    public function test_6_height_match()
    {
        $u1 = new User(['id' => 1, 'gender' => 'Male']);
        $pref = new PartnerPreference(['height_min' => '5ft 2in', 'height_max' => '5ft 8in']);
        $u1->setRelation('partnerPreference', $pref);
        $u2 = new User(['id' => 2, 'gender' => 'Female']);
        $u2->setRelation('profile', new Profile(['height' => '5ft 5in']));
        $res = $this->service->evaluateOneWay($u1, $u2);
        $this->assertContains('height', $res['matched']);
    }

    // 7. Height mismatch
    public function test_7_height_mismatch()
    {
        $u1 = new User(['id' => 1, 'gender' => 'Male']);
        $pref = new PartnerPreference(['priorities' => ['height' => 'doesnt_matter']]);
        $u1->setRelation('partnerPreference', $pref);
        $u2 = new User(['id' => 2, 'gender' => 'Female']);
        $u2->setRelation('profile', new Profile(['height' => '6ft 0in']));
        $res = $this->service->evaluateOneWay($u1, $u2);
        $this->assertFalse($res['must_have_failed']);
    }

    // 8. Religion match
    public function test_8_religion_match()
    {
        $u1 = new User(['id' => 1, 'gender' => 'Male']);
        $pref = new PartnerPreference(['religion' => ['Hindu']]);
        $u1->setRelation('partnerPreference', $pref);
        $u2 = new User(['id' => 2, 'gender' => 'Female']);
        $u2->setRelation('profile', new Profile(['religion' => 'Hindu']));
        $res = $this->service->evaluateOneWay($u1, $u2);
        $this->assertContains('religion', $res['matched']);
    }

    // 9. Religion mismatch
    public function test_9_religion_mismatch()
    {
        $u1 = new User(['id' => 1, 'gender' => 'Male']);
        $pref = new PartnerPreference(['religion' => ['Muslim']]);
        $u1->setRelation('partnerPreference', $pref);
        $u2 = new User(['id' => 2, 'gender' => 'Female']);
        $u2->setRelation('profile', new Profile(['religion' => 'Hindu']));
        $res = $this->service->evaluateOneWay($u1, $u2);
        $this->assertContains('religion', $res['unmatched']);
    }

    // 10. Religion doesn't matter
    public function test_10_religion_doesnt_matter()
    {
        $u1 = new User(['id' => 1, 'gender' => 'Male']);
        $pref = new PartnerPreference(['priorities' => ['religion' => 'doesnt_matter']]);
        $u1->setRelation('partnerPreference', $pref);
        $u2 = new User(['id' => 2, 'gender' => 'Female']);
        $u2->setRelation('profile', new Profile(['religion' => 'Sikh']));
        $res = $this->service->evaluateOneWay($u1, $u2);
        $this->assertFalse($res['must_have_failed']);
    }

    // 11. Community match
    public function test_11_community_match()
    {
        $u1 = new User(['id' => 1, 'gender' => 'Male']);
        $pref = new PartnerPreference(['priorities' => ['community' => 'preferred']]);
        $u1->setRelation('partnerPreference', $pref);
        $u2 = new User(['id' => 2, 'gender' => 'Female']);
        $profile2 = new Profile();
        $profile2->setRelation('community', (object)['name' => 'Vaishnav']);
        $u2->setRelation('profile', $profile2);
        $res = $this->service->evaluateOneWay($u1, $u2);
        $this->assertContains('community', $res['matched']);
    }

    // 12. Community mismatch
    public function test_12_community_mismatch()
    {
        $u1 = new User(['id' => 1, 'gender' => 'Male']);
        $pref = new PartnerPreference(['priorities' => ['community' => 'doesnt_matter']]);
        $u1->setRelation('partnerPreference', $pref);
        $u2 = new User(['id' => 2, 'gender' => 'Female']);
        $u2->setRelation('profile', new Profile());
        $res = $this->service->evaluateOneWay($u1, $u2);
        $this->assertFalse($res['must_have_failed']);
    }

    // 13. Education match
    public function test_13_education_match()
    {
        $u1 = new User(['id' => 1, 'gender' => 'Male']);
        $pref = new PartnerPreference(['education' => ['B.Tech / Graduate']]);
        $u1->setRelation('partnerPreference', $pref);
        $u2 = new User(['id' => 2, 'gender' => 'Female']);
        $u2->setRelation('profile', new Profile(['education_level' => 'B.Tech / Graduate']));
        $res = $this->service->evaluateOneWay($u1, $u2);
        $this->assertContains('education', $res['matched']);
    }

    // 14. Occupation match
    public function test_14_occupation_match()
    {
        $u1 = new User(['id' => 1, 'gender' => 'Male']);
        $pref = new PartnerPreference(['profession' => ['Software Engineer']]);
        $u1->setRelation('partnerPreference', $pref);
        $u2 = new User(['id' => 2, 'gender' => 'Female']);
        $u2->setRelation('profile', new Profile(['profession' => 'Software Engineer']));
        $res = $this->service->evaluateOneWay($u1, $u2);
        $this->assertContains('occupation', $res['matched']);
    }

    // 15. Location match
    public function test_15_location_match()
    {
        $u1 = new User(['id' => 1, 'gender' => 'Male']);
        $pref = new PartnerPreference(['preferred_cities' => ['New Delhi']]);
        $u1->setRelation('partnerPreference', $pref);
        $u2 = new User(['id' => 2, 'gender' => 'Female']);
        $u2->setRelation('profile', new Profile(['city' => 'New Delhi']));
        $res = $this->service->evaluateOneWay($u1, $u2);
        $this->assertContains('location', $res['matched']);
    }

    // 16. Any location
    public function test_16_any_location()
    {
        $u1 = new User(['id' => 1, 'gender' => 'Male']);
        $pref = new PartnerPreference(['priorities' => ['location' => 'doesnt_matter']]);
        $u1->setRelation('partnerPreference', $pref);
        $u2 = new User(['id' => 2, 'gender' => 'Female']);
        $u2->setRelation('profile', new Profile(['city' => 'Mumbai']));
        $res = $this->service->evaluateOneWay($u1, $u2);
        $this->assertFalse($res['must_have_failed']);
    }

    // 17. Diet match
    public function test_17_diet_match()
    {
        $u1 = new User(['id' => 1, 'gender' => 'Male']);
        $pref = new PartnerPreference(['diet' => 'Vegetarian']);
        $u1->setRelation('partnerPreference', $pref);
        $u2 = new User(['id' => 2, 'gender' => 'Female']);
        $u2->setRelation('profile', new Profile(['diet' => 'Vegetarian']));
        $res = $this->service->evaluateOneWay($u1, $u2);
        $this->assertContains('diet', $res['matched']);
    }

    // 18. Diet doesn't matter
    public function test_18_diet_doesnt_matter()
    {
        $u1 = new User(['id' => 1, 'gender' => 'Male']);
        $pref = new PartnerPreference(['diet' => null, 'priorities' => ['diet' => 'doesnt_matter']]);
        $u1->setRelation('partnerPreference', $pref);
        $u2 = new User(['id' => 2, 'gender' => 'Female']);
        $u2->setRelation('profile', new Profile(['diet' => 'Non-Vegetarian']));
        $res = $this->service->evaluateOneWay($u1, $u2);
        $this->assertFalse($res['must_have_failed']);
    }

    // 19. Smoking mismatch
    public function test_19_smoking_mismatch()
    {
        $u1 = new User(['id' => 1, 'gender' => 'Male']);
        $pref = new PartnerPreference(['smoking' => 'No', 'priorities' => ['smoking' => 'must_have']]);
        $u1->setRelation('partnerPreference', $pref);
        $u2 = new User(['id' => 2, 'gender' => 'Female']);
        $u2->setRelation('profile', new Profile(['smoking' => 'Yes']));
        $res = $this->service->evaluateOneWay($u1, $u2);
        $this->assertTrue($res['must_have_failed']);
        $this->assertContains('smoking', $res['unmatched']);
    }

    // 20. Drinking mismatch
    public function test_20_drinking_mismatch()
    {
        $u1 = new User(['id' => 1, 'gender' => 'Male']);
        $pref = new PartnerPreference(['drinking' => 'No', 'priorities' => ['drinking' => 'must_have']]);
        $u1->setRelation('partnerPreference', $pref);
        $u2 = new User(['id' => 2, 'gender' => 'Female']);
        $u2->setRelation('profile', new Profile(['drinking' => 'Yes']));
        $res = $this->service->evaluateOneWay($u1, $u2);
        $this->assertTrue($res['must_have_failed']);
        $this->assertContains('drinking', $res['unmatched']);
    }

    // 21. Family preference
    public function test_21_family_preference()
    {
        $u1 = new User(['id' => 1, 'gender' => 'Male']);
        $pref = new PartnerPreference(['family_type' => 'Nuclear Family']);
        $u1->setRelation('partnerPreference', $pref);
        $u2 = new User(['id' => 2, 'gender' => 'Female']);
        $u2->setRelation('profile', new Profile());
        $u2->setRelation('familyDetail', new FamilyDetail(['family_type' => 'Nuclear Family']));
        $res = $this->service->evaluateOneWay($u1, $u2);
        $this->assertContains('family_type', $res['matched']);
    }

    // 22. Multiple preference values
    public function test_22_multiple_preference_values()
    {
        $u1 = new User(['id' => 1, 'gender' => 'Male']);
        $pref = new PartnerPreference(['religion' => ['Hindu', 'Jain']]);
        $u1->setRelation('partnerPreference', $pref);
        $u2 = new User(['id' => 2, 'gender' => 'Female']);
        $u2->setRelation('profile', new Profile(['religion' => 'Jain']));
        $res = $this->service->evaluateOneWay($u1, $u2);
        $this->assertContains('religion', $res['matched']);
    }

    // 23. Must-have
    public function test_23_must_have_enforcement()
    {
        $u1 = new User(['id' => 1, 'gender' => 'Male']);
        $pref = new PartnerPreference([
            'religion' => ['Hindu'],
            'priorities' => ['religion' => PreferencePriority::MUST_HAVE->value]
        ]);
        $u1->setRelation('partnerPreference', $pref);
        $u2 = new User(['id' => 2, 'gender' => 'Female']);
        $u2->setRelation('profile', new Profile(['religion' => 'Muslim']));
        $res = $this->service->evaluateOneWay($u1, $u2);
        $this->assertTrue($res['must_have_failed']);
    }

    // 24. Preferred
    public function test_24_preferred_priority()
    {
        $u1 = new User(['id' => 1, 'gender' => 'Male']);
        $pref = new PartnerPreference([
            'age_min' => 22, 'age_max' => 30,
            'priorities' => ['age' => PreferencePriority::PREFERRED->value]
        ]);
        $u1->setRelation('partnerPreference', $pref);
        $u2 = new User(['id' => 2, 'gender' => 'Female']);
        $u2->setRelation('profile', new Profile(['date_of_birth' => now()->subYears(25)->format('Y-m-d')]));
        $res = $this->service->evaluateOneWay($u1, $u2);
        $this->assertContains('age', $res['preferred_matches']);
    }

    // 25. Doesn't matter
    public function test_25_doesnt_matter_priority()
    {
        $u1 = new User(['id' => 1, 'gender' => 'Male']);
        $pref = new PartnerPreference(['priorities' => ['age' => PreferencePriority::DOESNT_MATTER->value]]);
        $u1->setRelation('partnerPreference', $pref);
        $u2 = new User(['id' => 2, 'gender' => 'Female']);
        $u2->setRelation('profile', new Profile(['date_of_birth' => now()->subYears(60)->format('Y-m-d')]));
        $res = $this->service->evaluateOneWay($u1, $u2);
        $this->assertFalse($res['must_have_failed']);
    }

    // 26. Mutual match
    public function test_26_mutual_match()
    {
        $u1 = new User(['id' => 1, 'gender' => 'Male']);
        $u1->setRelation('profile', new Profile(['date_of_birth' => now()->subYears(28)->format('Y-m-d'), 'religion' => 'Hindu', 'city' => 'Delhi']));
        $u1->setRelation('partnerPreference', new PartnerPreference(['age_min' => 20, 'age_max' => 30, 'religion' => ['Hindu'], 'preferred_cities' => ['Delhi']]));

        $u2 = new User(['id' => 2, 'gender' => 'Female']);
        $u2->setRelation('profile', new Profile(['date_of_birth' => now()->subYears(25)->format('Y-m-d'), 'religion' => 'Hindu', 'city' => 'Delhi']));
        $u2->setRelation('partnerPreference', new PartnerPreference(['age_min' => 25, 'age_max' => 32, 'religion' => ['Hindu'], 'preferred_cities' => ['Delhi']]));

        $res = $this->service->evaluateMatch($u1, $u2);
        $this->assertTrue($res['is_mutual']);
        $this->assertGreaterThanOrEqual(65, $res['score']);
    }

    // 27. Non-mutual match
    public function test_27_non_mutual_match()
    {
        $u1 = new User(['id' => 1, 'gender' => 'Male']);
        $u1->setRelation('profile', new Profile(['date_of_birth' => now()->subYears(50)->format('Y-m-d')]));
        $u1->setRelation('partnerPreference', new PartnerPreference(['age_min' => 20, 'age_max' => 30]));

        $u2 = new User(['id' => 2, 'gender' => 'Female']);
        $u2->setRelation('profile', new Profile(['date_of_birth' => now()->subYears(25)->format('Y-m-d')]));
        $u2->setRelation('partnerPreference', new PartnerPreference(['age_min' => 20, 'age_max' => 30, 'priorities' => ['age' => 'must_have']]));

        $res = $this->service->evaluateMatch($u1, $u2);
        $this->assertFalse($res['is_mutual']);
        $this->assertTrue($res['must_have_failed']);
    }

    // 28. Missing profile data
    public function test_28_missing_profile_data()
    {
        $u1 = new User(['id' => 1, 'gender' => 'Male']);
        $u2 = new User(['id' => 2, 'gender' => 'Female']);
        $res = $this->service->evaluateOneWay($u1, $u2);
        $this->assertEquals(50, $res['score']);
        $this->assertFalse($res['must_have_failed']);
    }

    // 29. Missing preference data
    public function test_29_missing_preference_data()
    {
        $u1 = new User(['id' => 1, 'gender' => 'Male']);
        $u2 = new User(['id' => 2, 'gender' => 'Female']);
        $u2->setRelation('profile', new Profile(['religion' => 'Hindu']));
        $res = $this->service->evaluateOneWay($u1, $u2);
        $this->assertGreaterThan(0, $res['score']);
        $this->assertFalse($res['must_have_failed']);
    }

    // 30. Complete match
    public function test_30_complete_match()
    {
        $u1 = new User(['id' => 1, 'gender' => 'Male', 'is_verified_profile' => true]);
        $u1->setRelation('profile', new Profile([
            'date_of_birth' => now()->subYears(28)->format('Y-m-d'),
            'religion' => 'Hindu',
            'city' => 'Delhi',
            'state' => 'Delhi',
            'marital_status' => 'Unmarried',
            'education_level' => 'B.Tech',
            'diet' => 'Vegetarian',
        ]));
        $u1->setRelation('partnerPreference', new PartnerPreference([
            'age_min' => 20, 'age_max' => 30,
            'religion' => ['Hindu'],
            'preferred_cities' => ['Delhi'],
            'marital_status' => ['Unmarried'],
            'education' => ['B.Tech'],
            'diet' => 'Vegetarian',
        ]));

        $u2 = new User(['id' => 2, 'gender' => 'Female', 'is_verified_profile' => true]);
        $u2->setRelation('profile', new Profile([
            'date_of_birth' => now()->subYears(25)->format('Y-m-d'),
            'religion' => 'Hindu',
            'city' => 'Delhi',
            'state' => 'Delhi',
            'marital_status' => 'Unmarried',
            'education_level' => 'B.Tech',
            'diet' => 'Vegetarian',
        ]));
        $u2->setRelation('partnerPreference', new PartnerPreference([
            'age_min' => 25, 'age_max' => 32,
            'religion' => ['Hindu'],
            'preferred_cities' => ['Delhi'],
            'marital_status' => ['Unmarried'],
            'education' => ['B.Tech'],
            'diet' => 'Vegetarian',
        ]));

        $res = $this->service->evaluateMatch($u1, $u2);
        $this->assertGreaterThanOrEqual(90, $res['score']);
        $this->assertTrue($res['is_mutual']);
        $this->assertFalse($res['must_have_failed']);
    }
}

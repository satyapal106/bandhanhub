<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\User;
use App\Models\Profile;
use App\Models\PartnerPreference;
use App\Models\FamilyDetail;
use App\Services\ProfileCompletionService;

class ProfileCompletionServiceTest extends TestCase
{
    public function test_completion_calculates_percentage_based_on_config_weights()
    {
        $service = new ProfileCompletionService();

        $user = new User(['id' => 1, 'is_verified_profile' => false]);
        $profile = new Profile([
            'user_id' => 1,
            'date_of_birth' => '1995-05-15',
            'religion' => 'Hindu',
            'mother_tongue' => 'Hindi',
            'city' => 'Delhi',
            'education_level' => 'B.Tech',
        ]);
        $pref = new PartnerPreference(['user_id' => 1]);
        $family = new FamilyDetail(['user_id' => 1, 'family_type' => 'Nuclear']);

        $user->setRelation('profile', $profile);
        $user->setRelation('partnerPreference', $pref);
        $user->setRelation('familyDetail', $family);

        $result = $service->calculate($user);

        // basic (25) + education (20) + family (20) + preferences (20) = 85
        $this->assertEquals(85, $result['percentage']);
        $this->assertContains('Basic Information', $result['completed_sections']);
        $this->assertContains('Education & Career', $result['completed_sections']);
        $this->assertContains('Family & Lifestyle', $result['completed_sections']);
        $this->assertContains('Partner Preferences', $result['completed_sections']);
        $this->assertArrayHasKey('Profile Photo', $result['missing_sections']);
    }
}

<?php

namespace App\Services;

use App\Models\User;

class ProfileCompletionService
{
    /**
     * Calculate user profile completion metrics using configured section weights.
     */
    public function calculate(User $user): array
    {
        $weights = config('profile.completion_weights', [
            'basic'               => 25,
            'education_career'    => 20,
            'family_lifestyle'    => 20,
            'partner_preferences' => 20,
            'photo'               => 10,
            'verification'        => 5,
        ]);

        if ($user->exists) {
            $user->loadMissing(['profile', 'familyDetail', 'partnerPreference', 'photos']);
        }
        $profile = $user->profile;

        $completedSections = [];
        $missingSections   = [];
        $score = 0;

        // 1. Basic Information
        $basicFields = ['date_of_birth', 'religion', 'mother_tongue', 'marital_status', 'height', 'diet', 'city', 'state'];
        $filledBasic = 0;
        if ($profile) {
            foreach ($basicFields as $f) {
                if (!empty($profile->$f)) $filledBasic++;
            }
        }
        if ($filledBasic >= 4) {
            $score += $weights['basic'];
            $completedSections[] = 'Basic Information';
        } else {
            $missingSections['Basic Information'] = $weights['basic'];
        }

        // 2. Education & Career
        $eduFields = ['education_level', 'profession'];
        $filledEdu = 0;
        if ($profile) {
            foreach ($eduFields as $f) {
                if (!empty($profile->$f)) $filledEdu++;
            }
        }
        if ($filledEdu >= 1) {
            $score += $weights['education_career'];
            $completedSections[] = 'Education & Career';
        } else {
            $missingSections['Education & Career'] = $weights['education_career'];
        }

        // 3. Family & Lifestyle
        $hasFamily = $user->familyDetail && (!empty($user->familyDetail->family_type) || !empty($user->familyDetail->father_occupation));
        $hasBio = $profile && (!empty($profile->bio) || !empty($profile->hobbies));
        if ($hasFamily || $hasBio) {
            $score += $weights['family_lifestyle'];
            $completedSections[] = 'Family & Lifestyle';
        } else {
            $missingSections['Family & Lifestyle'] = $weights['family_lifestyle'];
        }

        // 4. Partner Preferences
        $hasPref = (bool) $user->partnerPreference;
        if ($hasPref) {
            $score += $weights['partner_preferences'];
            $completedSections[] = 'Partner Preferences';
        } else {
            $missingSections['Partner Preferences'] = $weights['partner_preferences'];
        }

        // 5. Photo
        $hasPhoto = !empty($user->profile_photo) || ($user->photos && $user->photos->count() > 0);
        if ($hasPhoto) {
            $score += $weights['photo'];
            $completedSections[] = 'Profile Photo';
        } else {
            $missingSections['Profile Photo'] = $weights['photo'];
        }

        // 6. Verification
        if ($user->is_verified_profile) {
            $score += $weights['verification'];
            $completedSections[] = 'Verification';
        } else {
            $missingSections['Verification'] = $weights['verification'];
        }

        return [
            'percentage'         => min(100, max(0, (int) round($score))),
            'completed_sections' => $completedSections,
            'missing_sections'   => $missingSections,
        ];
    }
}

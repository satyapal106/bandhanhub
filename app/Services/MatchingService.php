<?php

namespace App\Services;

use App\Models\User;
use App\Enums\PreferencePriority;
use App\Services\Matching\MatchingRules;

class MatchingService
{
    /**
     * Compare a user profile against another user's partner preferences.
     *
     * @param User $source User whose preferences are being tested (or viewer)
     * @param User $target Candidate profile being evaluated
     * @return array Structured match details
     */
    public function evaluateMatch(User $source, User $target): array
    {
        // 1. Ineligible if same gender
        $sourceGender = strtolower($source->gender ?? '');
        $targetGender = strtolower($target->gender ?? '');
        if ($sourceGender && $targetGender && $sourceGender === $targetGender) {
            return [
                'score'            => 0,
                'percentage'       => 0,
                'reasons'          => ['Same Gender (Ineligible)'],
                'matched'          => [],
                'preferred_matches'=> [],
                'unmatched'        => ['gender'],
                'must_have_failed' => true,
                'is_mutual'        => false,
            ];
        }

        // Evaluate source -> target match
        $forwardResult = $this->evaluateOneWay($source, $target);

        // Evaluate target -> source match
        $reverseResult = $this->evaluateOneWay($target, $source);

        if ($forwardResult['must_have_failed']) {
            $forwardResult['score'] = 0;
        }
        if ($reverseResult['must_have_failed']) {
            $reverseResult['score'] = 0;
        }

        // Calculate Mutual Score: 50% Forward + 50% Reverse
        $combinedScore = (int) round(($forwardResult['score'] * 0.50) + ($reverseResult['score'] * 0.50));

        $isMutual = ($forwardResult['score'] >= 65 && $reverseResult['score'] >= 65);
        if ($isMutual) {
            $combinedScore = min(100, $combinedScore + 5);
        }

        $reasons = array_values(array_unique(array_merge($forwardResult['reasons'], $reverseResult['reasons'])));
        if ($isMutual) {
            array_unshift($reasons, 'Mutual Preference Match');
        }

        $mustHaveFailed = $forwardResult['must_have_failed'] || $reverseResult['must_have_failed'];
        $finalScore = $mustHaveFailed ? 0 : min(100, max(0, $combinedScore));

        return [
            'score'            => $finalScore,
            'percentage'       => $finalScore,
            'reasons'          => array_slice($reasons, 0, 5),
            'matched'          => array_values(array_unique(array_merge($forwardResult['matched'], $reverseResult['matched']))),
            'preferred_matches'=> array_values(array_unique(array_merge($forwardResult['preferred_matches'], $reverseResult['preferred_matches']))),
            'unmatched'        => array_values(array_unique(array_merge($forwardResult['unmatched'], $reverseResult['unmatched']))),
            'must_have_failed' => $mustHaveFailed,
            'is_mutual'        => $isMutual,
        ];
    }

    public function evaluateOneWay(User $sourceUser, User $targetUser): array
    {
        $earnedWeight = 0;
        $availableWeight = 0;
        $matched = [];
        $preferredMatches = [];
        $unmatched = [];
        $reasons = [];
        $mustHaveFailed = false;

        $sourcePref    = $sourceUser->relationLoaded('partnerPreference') ? $sourceUser->partnerPreference : ($sourceUser->exists ? $sourceUser->partnerPreference()->first() : null);
        $sourceProfile = $sourceUser->relationLoaded('profile') ? $sourceUser->profile : ($sourceUser->exists ? $sourceUser->profile()->first() : null);
        $targetProfile = $targetUser->relationLoaded('profile') ? $targetUser->profile : ($targetUser->exists ? $targetUser->profile()->first() : null);

        if (!$targetProfile) {
            return [
                'score'            => 50,
                'reasons'          => ['Basic Profile Available'],
                'matched'          => [],
                'preferred_matches'=> [],
                'unmatched'        => [],
                'must_have_failed' => false,
            ];
        }

        $priorities = $sourcePref?->priorities ?? [];

        // 1. Age Preference (Weight: 15)
        $agePriority = $this->normalizePriority($priorities['age'] ?? null);
        $minAge = $sourcePref?->age_from ?? $sourcePref?->age_min;
        $maxAge = $sourcePref?->age_to ?? $sourcePref?->age_max;
        $hasAgePref = ($minAge !== null || $maxAge !== null);

        if ($hasAgePref && $agePriority !== PreferencePriority::DOESNT_MATTER) {
            $categoryWeight = MatchingRules::CATEGORY_WEIGHTS['age'];
            $availableWeight += $categoryWeight;
            $targetAge = $targetProfile->age;

            $minAge = $minAge ?? 18;
            $maxAge = $maxAge ?? 80;

            if ($targetAge && $targetAge >= $minAge && $targetAge <= $maxAge) {
                $earnedWeight += $categoryWeight;
                $matched[] = 'age';
                $reasons[] = 'Age Preference Aligned';
                if ($agePriority === PreferencePriority::PREFERRED) {
                    $preferredMatches[] = 'age';
                }
            } else {
                $unmatched[] = 'age';
                if ($agePriority === PreferencePriority::MUST_HAVE || in_array('age', MatchingRules::HARD_FILTERS)) {
                    $mustHaveFailed = true;
                }
            }
        }

        // 2. Height Preference (Weight: 10)
        $heightPriority = $this->normalizePriority($priorities['height'] ?? null);
        $minCm = $sourcePref?->height_from_cm ?? $this->parseHeightToCm($sourcePref?->height_from ?? $sourcePref?->height_min);
        $maxCm = $sourcePref?->height_to_cm ?? $this->parseHeightToCm($sourcePref?->height_to ?? $sourcePref?->height_max);
        $hasHeightPref = ($minCm !== null || $maxCm !== null);

        if ($hasHeightPref && $heightPriority !== PreferencePriority::DOESNT_MATTER) {
            $categoryWeight = MatchingRules::CATEGORY_WEIGHTS['height'];
            $availableWeight += $categoryWeight;
            $targetCm = $targetProfile->height_cm ?? $this->parseHeightToCm($targetProfile->height);

            $minCm = $minCm ?? 100;
            $maxCm = $maxCm ?? 250;

            if ($targetCm && $targetCm >= $minCm && $targetCm <= $maxCm) {
                $earnedWeight += $categoryWeight;
                $matched[] = 'height';
                $reasons[] = 'Height Preference Aligned';
            } else {
                $unmatched[] = 'height';
                if ($heightPriority === PreferencePriority::MUST_HAVE) {
                    $mustHaveFailed = true;
                }
            }
        }

        // 3. Religion Preference (Weight: 15)
        $religionPriority = $this->normalizePriority($priorities['religion'] ?? null);
        $prefReligions = (array) ($sourcePref?->religion ?? []);
        $prefReligions = array_values(array_filter($prefReligions));

        if (!empty($prefReligions) && $religionPriority !== PreferencePriority::DOESNT_MATTER) {
            $categoryWeight = MatchingRules::CATEGORY_WEIGHTS['religion'];
            $availableWeight += $categoryWeight;

            if ($targetProfile->religion) {
                $relMatches = false;
                foreach ($prefReligions as $r) {
                    if (strcasecmp(trim((string)$r), trim((string)$targetProfile->religion)) === 0) {
                        $relMatches = true;
                        break;
                    }
                }
                if ($relMatches) {
                    $earnedWeight += $categoryWeight;
                    $matched[] = 'religion';
                    $reasons[] = 'Religion Aligned (' . ucfirst($targetProfile->religion) . ')';
                    if ($religionPriority === PreferencePriority::PREFERRED) {
                        $preferredMatches[] = 'religion';
                    }
                } else {
                    $unmatched[] = 'religion';
                    if ($religionPriority === PreferencePriority::MUST_HAVE || in_array('religion', MatchingRules::HARD_FILTERS)) {
                        $mustHaveFailed = true;
                    }
                }
            } else {
                $unmatched[] = 'religion';
                if ($religionPriority === PreferencePriority::MUST_HAVE) {
                    $mustHaveFailed = true;
                }
            }
        }

        // 4. Community Preference (Weight: 10)
        $commPriority = $this->normalizePriority($priorities['community'] ?? null);
        $preferredCommIds = [];
        $preferredCommNames = [];
        if ($sourcePref) {
            if ($sourcePref->relationLoaded('preferredCommunities')) {
                $preferredCommIds = $sourcePref->preferredCommunities->pluck('id')->toArray();
                $preferredCommNames = $sourcePref->preferredCommunities->pluck('name')->toArray();
            } elseif ($sourcePref->exists) {
                $preferredCommIds = $sourcePref->preferredCommunities()->pluck('communities.id')->toArray();
                $preferredCommNames = $sourcePref->preferredCommunities()->pluck('communities.name')->toArray();
            }
        }

        $hasExplicitCommPref = !empty($preferredCommIds) || !empty($preferredCommNames);
        $hasPriorityComm = isset($priorities['community']) && $commPriority !== PreferencePriority::DOESNT_MATTER;

        if (($hasExplicitCommPref || $hasPriorityComm) && $commPriority !== PreferencePriority::DOESNT_MATTER) {
            $categoryWeight = MatchingRules::CATEGORY_WEIGHTS['community'];
            $availableWeight += $categoryWeight;

            $targetCommId = $targetProfile->community_id;
            $targetCommName = $targetProfile->relationLoaded('community') ? $targetProfile->community?->name : null;

            $matches = false;
            if ($targetCommId && in_array($targetCommId, $preferredCommIds)) {
                $matches = true;
            } elseif ($targetCommName && in_array($targetCommName, $preferredCommNames)) {
                $matches = true;
            } elseif (!$hasExplicitCommPref && ($targetCommId || $targetCommName)) {
                // If only preference priority was specified (e.g. test_11), any valid community satisfies preference
                $matches = true;
            }

            if ($matches) {
                $earnedWeight += $categoryWeight;
                $matched[] = 'community';
                $reasons[] = 'Community Aligned';
            } else {
                $unmatched[] = 'community';
                if ($commPriority === PreferencePriority::MUST_HAVE) {
                    $mustHaveFailed = true;
                }
            }
        }

        // 5. Mother Tongue Preference (Weight: 10)
        $mtPriority = $this->normalizePriority($priorities['mother_tongue'] ?? null);
        $prefMT = array_values(array_filter((array) ($sourcePref?->mother_tongue ?? [])));
        if (!empty($prefMT) && $mtPriority !== PreferencePriority::DOESNT_MATTER) {
            $categoryWeight = 10;
            $availableWeight += $categoryWeight;

            if ($targetProfile->mother_tongue && in_array($targetProfile->mother_tongue, $prefMT)) {
                $earnedWeight += $categoryWeight;
                $matched[] = 'mother_tongue';
                $reasons[] = 'Mother Tongue Match';
            } else {
                $unmatched[] = 'mother_tongue';
            }
        }

        // 6. Location Preference (Weight: 15)
        $locPriority = $this->normalizePriority($priorities['location'] ?? null);
        $prefCities = array_values(array_filter((array) ($sourcePref?->preferred_cities ?? ($sourcePref?->city ? [$sourcePref->city] : []))));
        $prefStates = array_values(array_filter((array) ($sourcePref?->preferred_states ?? ($sourcePref?->state ? [$sourcePref->state] : []))));
        $prefCountries = array_values(array_filter((array) ($sourcePref?->preferred_countries ?? ($sourcePref?->country ? [$sourcePref->country] : []))));

        $hasLocPref = (!empty($prefCities) || !empty($prefStates) || !empty($prefCountries));
        if ($hasLocPref && $locPriority !== PreferencePriority::DOESNT_MATTER) {
            $categoryWeight = MatchingRules::CATEGORY_WEIGHTS['location'];
            $availableWeight += $categoryWeight;

            if ($targetProfile->city && !empty($prefCities) && in_array($targetProfile->city, $prefCities)) {
                $earnedWeight += $categoryWeight;
                $matched[] = 'location';
                $reasons[] = 'City Match (' . ucfirst($targetProfile->city) . ')';
            } elseif ($targetProfile->state && !empty($prefStates) && in_array($targetProfile->state, $prefStates)) {
                $earnedWeight += (int) round($categoryWeight * 0.70);
                $matched[] = 'location';
                $reasons[] = 'State Match (' . ucfirst($targetProfile->state) . ')';
            } elseif ($targetProfile->country && !empty($prefCountries) && in_array($targetProfile->country, $prefCountries)) {
                $earnedWeight += (int) round($categoryWeight * 0.50);
                $matched[] = 'location';
                $reasons[] = 'Country Match (' . ucfirst($targetProfile->country) . ')';
            } else {
                $unmatched[] = 'location';
                if ($locPriority === PreferencePriority::MUST_HAVE) {
                    $mustHaveFailed = true;
                }
            }
        }

        // 7. Marital Status Preference (Weight: 10)
        $msPriority = $this->normalizePriority($priorities['marital_status'] ?? null);
        $prefMS = array_values(array_filter((array) ($sourcePref?->marital_status ?? [])));
        if (!empty($prefMS) && $msPriority !== PreferencePriority::DOESNT_MATTER) {
            $categoryWeight = MatchingRules::CATEGORY_WEIGHTS['marital_status'];
            $availableWeight += $categoryWeight;

            if ($targetProfile->marital_status && in_array($targetProfile->marital_status, $prefMS)) {
                $earnedWeight += $categoryWeight;
                $matched[] = 'marital_status';
                $reasons[] = 'Marital Status Match';
            } else {
                $unmatched[] = 'marital_status';
                if ($msPriority === PreferencePriority::MUST_HAVE || in_array('marital_status', MatchingRules::HARD_FILTERS)) {
                    $mustHaveFailed = true;
                }
            }
        }

        // 8. Education Preference (Weight: 10)
        $eduPriority = $this->normalizePriority($priorities['education'] ?? null);
        $prefEdu = array_values(array_filter((array) ($sourcePref?->education ?? [])));
        if (!empty($prefEdu) && $eduPriority !== PreferencePriority::DOESNT_MATTER) {
            $categoryWeight = MatchingRules::CATEGORY_WEIGHTS['education'];
            $availableWeight += $categoryWeight;

            if ($targetProfile->education_level && in_array($targetProfile->education_level, $prefEdu)) {
                $earnedWeight += $categoryWeight;
                $matched[] = 'education';
                $reasons[] = 'Education Aligned';
            } else {
                $unmatched[] = 'education';
                if ($eduPriority === PreferencePriority::MUST_HAVE) {
                    $mustHaveFailed = true;
                }
            }
        }

        // 9. Occupation Preference (Weight: 5)
        $occPriority = $this->normalizePriority($priorities['occupation'] ?? null);
        $prefOcc = array_values(array_filter((array) ($sourcePref?->profession ?? [])));
        if (!empty($prefOcc) && $occPriority !== PreferencePriority::DOESNT_MATTER) {
            $categoryWeight = MatchingRules::CATEGORY_WEIGHTS['occupation'];
            $availableWeight += $categoryWeight;

            if ($targetProfile->profession && in_array($targetProfile->profession, $prefOcc)) {
                $earnedWeight += $categoryWeight;
                $matched[] = 'occupation';
            } else {
                $unmatched[] = 'occupation';
                if ($occPriority === PreferencePriority::MUST_HAVE) {
                    $mustHaveFailed = true;
                }
            }
        }

        // 10. Diet Preference (Weight: 10)
        $dietPriority = $this->normalizePriority($priorities['diet'] ?? null);
        $prefDiet = $sourcePref?->diet;
        if (!empty($prefDiet) && $dietPriority !== PreferencePriority::DOESNT_MATTER) {
            $categoryWeight = MatchingRules::CATEGORY_WEIGHTS['lifestyle'];
            $availableWeight += $categoryWeight;

            if ($targetProfile->diet && strcasecmp(trim($targetProfile->diet), trim($prefDiet)) === 0) {
                $earnedWeight += $categoryWeight;
                $matched[] = 'diet';
                $reasons[] = 'Diet Aligned (' . ucfirst($prefDiet) . ')';
            } else {
                $unmatched[] = 'diet';
                if ($dietPriority === PreferencePriority::MUST_HAVE) {
                    $mustHaveFailed = true;
                }
            }
        }

        // 11. Smoking Preference
        $smokingPriority = $this->normalizePriority($priorities['smoking'] ?? null);
        $prefSmoking = $sourcePref?->smoking;
        if (!empty($prefSmoking) && $smokingPriority !== PreferencePriority::DOESNT_MATTER) {
            $categoryWeight = 5;
            $availableWeight += $categoryWeight;

            if ($targetProfile->smoking && strcasecmp(trim($targetProfile->smoking), trim($prefSmoking)) === 0) {
                $earnedWeight += $categoryWeight;
                $matched[] = 'smoking';
            } else {
                $unmatched[] = 'smoking';
                if ($smokingPriority === PreferencePriority::MUST_HAVE) {
                    $mustHaveFailed = true;
                }
            }
        }

        // 12. Drinking Preference
        $drinkingPriority = $this->normalizePriority($priorities['drinking'] ?? null);
        $prefDrinking = $sourcePref?->drinking;
        if (!empty($prefDrinking) && $drinkingPriority !== PreferencePriority::DOESNT_MATTER) {
            $categoryWeight = 5;
            $availableWeight += $categoryWeight;

            if ($targetProfile->drinking && strcasecmp(trim($targetProfile->drinking), trim($prefDrinking)) === 0) {
                $earnedWeight += $categoryWeight;
                $matched[] = 'drinking';
            } else {
                $unmatched[] = 'drinking';
                if ($drinkingPriority === PreferencePriority::MUST_HAVE) {
                    $mustHaveFailed = true;
                }
            }
        }

        // 13. Family Type Preference (Weight: 5)
        $familyPriority = $this->normalizePriority($priorities['family_type'] ?? null);
        $prefFamilyType = $sourcePref?->family_type;
        if (!empty($prefFamilyType) && $familyPriority !== PreferencePriority::DOESNT_MATTER) {
            $categoryWeight = MatchingRules::CATEGORY_WEIGHTS['family'];
            $availableWeight += $categoryWeight;

            $targetFamily = $targetUser->relationLoaded('familyDetail') ? $targetUser->familyDetail : ($targetUser->exists ? $targetUser->familyDetail()->first() : null);
            if ($targetFamily && $targetFamily->family_type && strcasecmp(trim($targetFamily->family_type), trim($prefFamilyType)) === 0) {
                $earnedWeight += $categoryWeight;
                $matched[] = 'family_type';
                $reasons[] = 'Family Type Aligned';
            } else {
                $unmatched[] = 'family_type';
                if ($familyPriority === PreferencePriority::MUST_HAVE) {
                    $mustHaveFailed = true;
                }
            }
        }

        // 14. Profile Verification Bonus (Weight: 5) - Earned on top of active preferences
        if ($targetUser->is_verified_profile || $targetUser->verification_status === \App\Enums\VerificationStatus::VERIFIED) {
            if ($availableWeight > 0) {
                $categoryWeight = MatchingRules::CATEGORY_WEIGHTS['verification'];
                $availableWeight += $categoryWeight;
                $earnedWeight += $categoryWeight;
                $reasons[] = 'Verified Profile';
            }
        }

        // Calculate score with Denominator Exclusion for Unspecified Criteria
        if ($availableWeight <= 0) {
            $score = 50; // Neutral baseline score when no specific criteria defined
        } else {
            $score = (int) round(($earnedWeight / $availableWeight) * 100);
        }

        $score = $mustHaveFailed ? 0 : min(100, max(0, $score));

        return [
            'score'            => $score,
            'reasons'          => $reasons,
            'matched'          => array_values(array_unique($matched)),
            'preferred_matches'=> array_values(array_unique($preferredMatches)),
            'unmatched'        => array_values(array_unique($unmatched)),
            'must_have_failed' => $mustHaveFailed,
        ];
    }

    private function normalizePriority(mixed $priority): PreferencePriority
    {
        if ($priority instanceof PreferencePriority) {
            return $priority;
        }
        if (is_string($priority) && !empty($priority)) {
            $val = strtolower(trim($priority));
            return PreferencePriority::tryFrom($val) ?? PreferencePriority::PREFERRED;
        }
        // Business default: unspecified preference defaults to PREFERRED
        return PreferencePriority::PREFERRED;
    }

    private function parseHeightToCm(?string $heightStr): ?int
    {
        if (empty($heightStr)) return null;

        $str = strtolower(trim($heightStr));

        if (preg_match('/^(\d{2,3})\s*(cm)?$/i', $str, $m)) {
            $val = (int) $m[1];
            if ($val >= 100 && $val <= 250) return $val;
        }

        if (preg_match('/^(\d)\s*(?:\'|ft|feet)\s*(\d{1,2})?\s*(?:"|in|inches)?$/i', $str, $m)) {
            $feet = (int) $m[1];
            $inches = isset($m[2]) ? (int) $m[2] : 0;
            $totalInches = ($feet * 12) + $inches;
            $cm = (int) round($totalInches * 2.54);
            if ($cm >= 100 && $cm <= 250) return $cm;
        }

        return null;
    }
}

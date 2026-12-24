<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SearchService
{
    /**
     * Search and filter profiles with optimized query execution.
     *
     * @param array $filters
     * @param int $perPage
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function filter(array $filters, int $perPage = 12)
    {
        $user = Auth::user();

        $query = User::activeAndApproved()
            ->excludeUserAndBlocked($user)
            ->with(['profile', 'primaryPhoto']);

        // Gender Enforcement & Filter Handling
        if (!empty($filters['looking_for'])) {
            $query->where('gender', strtolower($filters['looking_for']));
        } elseif ($user && !empty($user->gender)) {
            $userIsMale = in_array(strtolower($user->gender), ['male', 'man']);
            $oppositeGender = $userIsMale ? 'female' : 'male';
            $query->where('gender', $oppositeGender);
        }

        // Consolidated high-performance Profile attribute filtering
        $query->whereHas('profile', function ($q) use ($filters) {

            // Age Range handling (both age_from/age_to and age_range format)
            $ageFrom = $filters['age_from'] ?? null;
            $ageTo   = $filters['age_to'] ?? null;

            if (!empty($filters['age_range']) && $filters['age_range'] !== 'all') {
                if (str_contains($filters['age_range'], '-')) {
                    $parts = explode('-', $filters['age_range']);
                    $ageFrom = (int) $parts[0];
                    $ageTo   = (int) $parts[1];
                } elseif (str_contains($filters['age_range'], '+')) {
                    $ageFrom = (int) str_replace('+', '', $filters['age_range']);
                    $ageTo   = 80;
                }
            }

            if ($ageFrom || $ageTo) {
                $from = $ageFrom ? (int) $ageFrom : 18;
                $to   = $ageTo ? (int) $ageTo : 80;
                $q->whereBetween('date_of_birth', [
                    now()->subYears($to + 1)->addDay()->startOfDay(),
                    now()->subYears($from)->endOfDay(),
                ]);
            }

            // Religion (ID or Name)
            if (!empty($filters['religion']) && $filters['religion'] !== 'all') {
                $relVal = $filters['religion'];
                if (is_numeric($relVal)) {
                    $relModel = \App\Models\Religion::find($relVal);
                    $relName = $relModel ? $relModel->name : $relVal;
                    $q->where(function ($sub) use ($relVal, $relName) {
                        $sub->where('religion', $relName)
                            ->orWhere('religion', 'like', '%' . $relName . '%')
                            ->orWhere('religion', $relVal);
                    });
                } else {
                    $q->where(function ($sub) use ($relVal) {
                        $sub->where('religion', $relVal)
                            ->orWhere('religion', 'like', '%' . $relVal . '%');
                    });
                }
            }

            // Community (ID or Name)
            if (!empty($filters['community_id']) && $filters['community_id'] !== 'all') {
                $commVal = $filters['community_id'];
                if (is_numeric($commVal)) {
                    $q->where('community_id', $commVal);
                } else {
                    $commModel = \App\Models\Community::where('name', $commVal)->first();
                    if ($commModel) {
                        $q->where('community_id', $commModel->id);
                    } else {
                        $q->where('community_id', $commVal);
                    }
                }
            }

            // Mother Tongue
            if (!empty($filters['mother_tongue']) && $filters['mother_tongue'] !== 'all') {
                $mt = $filters['mother_tongue'];
                $q->where(function ($sub) use ($mt) {
                    $sub->where('mother_tongue', $mt)
                        ->orWhere('mother_tongue', 'like', '%' . $mt . '%');
                });
            }

            // Education
            if (!empty($filters['education']) && $filters['education'] !== 'all') {
                $eduVal = $filters['education'];
                if (is_numeric($eduVal)) {
                    $eduModel = \App\Models\Qualification::find($eduVal);
                    $eduName = $eduModel ? $eduModel->name : $eduVal;
                    $q->where(function ($sub) use ($eduVal, $eduName) {
                        $sub->where('education_level', 'like', '%' . $eduName . '%')
                            ->orWhere('education_level', $eduVal);
                    });
                } else {
                    $q->where('education_level', 'like', '%' . $eduVal . '%');
                }
            }

            // Profession / Occupation
            if (!empty($filters['profession']) && $filters['profession'] !== 'all') {
                $profVal = $filters['profession'];
                if (is_numeric($profVal)) {
                    $profModel = \App\Models\Occupation::find($profVal);
                    $profName = $profModel ? $profModel->name : $profVal;
                    $q->where(function ($sub) use ($profVal, $profName) {
                        $sub->where('profession', 'like', '%' . $profName . '%')
                            ->orWhere('profession', $profVal);
                    });
                } else {
                    $q->where('profession', 'like', '%' . $profVal . '%');
                }
            }

            // Marital Status (Handles numeric ID, exact DB name, and slug strings)
            if (!empty($filters['marital_status']) && $filters['marital_status'] !== 'all') {
                $msVal = $filters['marital_status'];
                if (is_numeric($msVal)) {
                    $msModel = \App\Models\MaritalStatus::find($msVal);
                    $msName = $msModel ? $msModel->name : $msVal;
                } else {
                    $msName = $msVal;
                }
                $slug = \Illuminate\Support\Str::slug($msName, '_');
                $q->where(function ($sub) use ($msVal, $msName, $slug) {
                    $sub->where('marital_status', $msName)
                        ->orWhere('marital_status', $slug)
                        ->orWhere('marital_status', 'like', '%' . $msName . '%')
                        ->orWhere('marital_status', $msVal);
                });
            }

            // City / State / Country (Structured or String)
            if (!empty($filters['city']) && $filters['city'] !== 'all') {
                $cityVal = $filters['city'];
                if (is_numeric($cityVal)) {
                    $cityModel = \App\Models\City::find($cityVal);
                    $cityName = $cityModel ? $cityModel->name : $cityVal;
                    $q->where(function ($sub) use ($cityVal, $cityName) {
                        $sub->where('city', 'like', '%' . $cityName . '%')
                            ->orWhere('city', $cityVal);
                    });
                } else {
                    $q->where('city', 'like', '%' . $cityVal . '%');
                }
            }

            if (!empty($filters['state']) && $filters['state'] !== 'all') {
                $stateVal = $filters['state'];
                if (is_numeric($stateVal)) {
                    $stateModel = \App\Models\State::find($stateVal);
                    $stateName = $stateModel ? $stateModel->name : $stateVal;
                    $q->where(function ($sub) use ($stateVal, $stateName) {
                        $sub->where('state', 'like', '%' . $stateName . '%')
                            ->orWhere('state', $stateVal);
                    });
                } else {
                    $q->where('state', 'like', '%' . $stateVal . '%');
                }
            }

            if (!empty($filters['country']) && $filters['country'] !== 'all') {
                $q->where('country', $filters['country']);
            }

            // Location fallback (if single location parameter submitted from legacy/hero input)
            if (!empty($filters['location']) && $filters['location'] !== 'all') {
                $loc = $filters['location'];
                $q->where(function ($sub) use ($loc) {
                    $sub->where('city', 'like', "%{$loc}%")
                        ->orWhere('state', 'like', "%{$loc}%")
                        ->orWhere('country', 'like', "%{$loc}%");
                });
            }

            // Diet
            if (!empty($filters['diet']) && $filters['diet'] !== 'all') {
                $q->where('diet', $filters['diet']);
            }

            // Income Range
            if (!empty($filters['income']) && $filters['income'] !== 'all') {
                $q->where('annual_income', $filters['income']);
            }
        });

        // Verified Profiles Only
        if (!empty($filters['verified_only'])) {
            $query->where('is_verified_profile', true);
        }

        // Premium Only
        if (!empty($filters['premium_only'])) {
            $query->whereHas('profile', fn($q) => $q->where('is_premium', true));
        }

        // With Photo Only
        if (!empty($filters['with_photo'])) {
            $query->where(function ($q) {
                $q->whereNotNull('profile_photo')
                  ->orWhereHas('photos');
            });
        }

        // Keyword search on name or bio
        if (!empty($filters['q'])) {
            $qStr = $filters['q'];
            $query->where(function ($q) use ($qStr) {
                $q->where('name', 'like', "%{$qStr}%")
                  ->orWhereHas('profile', fn($sub) => $sub->where('bio', 'like', "%{$qStr}%"));
            });
        }

        // Sorting
        $sort = $filters['sort'] ?? 'newest';
        match ($sort) {
            'oldest'     => $query->oldest(),
            'completion' => $query->orderByDesc(DB::raw('(SELECT profile_completion FROM profiles WHERE profiles.user_id = users.id)')),
            default      => $query->latest(),
        };

        $results = $query->paginate($perPage)->withQueryString();

        if ($user) {
            $results->getCollection()->transform(function ($targetUser) use ($user) {
                $details = $user->calculateMatchDetails($targetUser);
                $targetUser->match_percentage = $details['score'];
                $targetUser->match_reasons    = $details['reasons'];
                $targetUser->is_mutual_match  = $details['is_mutual'];
                return $targetUser;
            });
        }

        return $results;
    }
}

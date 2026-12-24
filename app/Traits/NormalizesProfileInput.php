<?php

namespace App\Traits;

use App\Models\BodyType;
use App\Models\Community;
use App\Models\DietType;
use App\Models\Height;
use App\Models\IncomeRange;
use App\Models\MaritalStatus;
use App\Models\MotherTongue;
use App\Models\Occupation;
use App\Models\Qualification;
use App\Models\Religion;
use App\Models\Weight;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

trait NormalizesProfileInput
{
    /**
     * Normalize request input for Profile creation and update.
     * Maps alternate parameter names (dob <-> date_of_birth, etc.) and resolves numeric lookup IDs to string names.
     */
    protected function normalizeProfileInput(Request $request): array
    {
        $input = $request->all();

        // 1. Date of Birth
        $dob = $input['dob'] ?? $input['date_of_birth'] ?? null;
        if ($dob) {
            $input['dob']           = $dob;
            $input['date_of_birth'] = $dob;
        }

        // 2. Religion (ID or Name)
        $religionVal = $input['religion'] ?? $input['religion_id'] ?? $input['religion_name'] ?? null;
        if ($religionVal !== null && $religionVal !== '') {
            if (is_numeric($religionVal)) {
                $religionName = Religion::find($religionVal)?->name;
                if ($religionName) {
                    $religionVal = $religionName;
                }
            }
            $input['religion'] = (string) $religionVal;
        }

        // 3. Marital Status (ID or Name)
        $maritalVal = $input['marital_status'] ?? $input['marital_status_id'] ?? $input['marital_status_name'] ?? null;
        if ($maritalVal !== null && $maritalVal !== '') {
            if (is_numeric($maritalVal)) {
                $maritalName = MaritalStatus::find($maritalVal)?->name;
                if ($maritalName) {
                    $maritalVal = $maritalName;
                }
            }
            $input['marital_status'] = (string) $maritalVal;
        }

        // 4. Education / Qualification (ID or Name)
        $eduVal = $input['education'] ?? $input['education_level'] ?? $input['qualification_id'] ?? $input['education_id'] ?? null;
        if ($eduVal !== null && $eduVal !== '') {
            if (is_numeric($eduVal)) {
                $qualName = Qualification::find($eduVal)?->name;
                if ($qualName) {
                    $eduVal = $qualName;
                }
            }
            $input['education']       = (string) $eduVal;
            $input['education_level'] = (string) $eduVal;
        }

        // 5. Occupation / Profession (ID or Name)
        $occVal = $input['occupation'] ?? $input['profession'] ?? $input['occupation_id'] ?? null;
        if ($occVal !== null && $occVal !== '') {
            if (is_numeric($occVal)) {
                $occName = Occupation::find($occVal)?->name;
                if ($occName) {
                    $occVal = $occName;
                }
            }
            $input['occupation'] = (string) $occVal;
            $input['profession'] = (string) $occVal;
        }

        // 6. Mother Tongue (ID or Name)
        $mtVal = $input['mother_tongue'] ?? $input['mother_tongue_id'] ?? null;
        if ($mtVal !== null && $mtVal !== '') {
            if (is_numeric($mtVal)) {
                $mtName = MotherTongue::find($mtVal)?->name;
                if ($mtName) {
                    $mtVal = $mtName;
                }
            }
            $input['mother_tongue'] = (string) $mtVal;
        }

        // 7. Income (ID or Name)
        $incVal = $input['income'] ?? $input['annual_income'] ?? $input['income_range_id'] ?? null;
        if ($incVal !== null && $incVal !== '') {
            if (is_numeric($incVal)) {
                $incName = IncomeRange::find($incVal)?->name;
                if ($incName) {
                    $incVal = $incName;
                }
            }
            $input['income']        = (string) $incVal;
            $input['annual_income'] = (string) $incVal;
        }

        // 8. Diet (ID or Name)
        $dietVal = $input['diet'] ?? $input['diet_type_id'] ?? null;
        if ($dietVal !== null && $dietVal !== '') {
            if (is_numeric($dietVal)) {
                $dietName = DietType::find($dietVal)?->name;
                if ($dietName) {
                    $dietVal = $dietName;
                }
            }
            $input['diet'] = (string) $dietVal;
        }

        // 9. Height (normalize legacy apostrophe format e.g. 5' 6" -> 5ft 6in, or lookup explicit height_id)
        $heightIdVal = $input['height_id'] ?? null;
        $heightVal = $input['height'] ?? null;
        if (($heightVal === null || $heightVal === '') && $heightIdVal !== null && is_numeric($heightIdVal)) {
            $heightVal = Height::find($heightIdVal)?->name;
        }
        if ($heightVal !== null && $heightVal !== '') {
            $heightStr = trim((string) $heightVal);
            if (preg_match('/^(\d+)\s*(?:\'|ft)\s*(\d+)\s*(?:"|in)?$/i', $heightStr, $hm)) {
                $heightStr = ((int) $hm[1]) . 'ft ' . ((int) $hm[2]) . 'in';
            }
            $input['height'] = $heightStr;
        }

        // 10. Weight (normalize numeric kg values like "65" -> "65 kg"; only lookup Weight::find for explicit weight_id)
        $weightIdVal = $input['weight_id'] ?? null;
        $weightVal = $input['weight'] ?? null;
        if (($weightVal === null || $weightVal === '') && $weightIdVal !== null && is_numeric($weightIdVal)) {
            $weightVal = Weight::find($weightIdVal)?->name;
        }
        if ($weightVal !== null && $weightVal !== '') {
            $weightStr = trim((string) $weightVal);
            if (is_numeric($weightStr)) {
                $weightStr = ((int) round((float) $weightStr)) . ' kg';
            } elseif (preg_match('/^(\d+)\s*kgs?$/i', $weightStr, $wm)) {
                $weightStr = ((int) $wm[1]) . ' kg';
            }
            $input['weight'] = $weightStr;
        }

        // 11. Body Type (ID or Name)
        $btVal = $input['body_type'] ?? $input['body_type_id'] ?? null;
        if ($btVal !== null && $btVal !== '') {
            if (is_numeric($btVal)) {
                $btName = BodyType::find($btVal)?->name;
                if ($btName) {
                    $btVal = $btName;
                }
            }
            $input['body_type'] = (string) $btVal;
        }

        // 12. About / Bio & Work Status / Family Sibling aliases
        $about = $input['about'] ?? $input['bio'] ?? null;
        if ($about !== null) {
            $input['about'] = $about;
            $input['bio']   = $about;
        }

        $workStatus = $input['work_status'] ?? $input['working_with'] ?? $input['employment_type'] ?? null;
        if ($workStatus !== null && $workStatus !== '') {
            $input['work_status'] = (string) $workStatus;
        }

        if (!isset($input['brothers_count']) && isset($input['brothers'])) {
            $input['brothers_count'] = $input['brothers'] === '3+' ? 3 : (is_numeric($input['brothers']) ? (int) $input['brothers'] : null);
        }
        if (!isset($input['sisters_count']) && isset($input['sisters'])) {
            $input['sisters_count'] = $input['sisters'] === '3+' ? 3 : (is_numeric($input['sisters']) ? (int) $input['sisters'] : null);
        }
        if (!isset($input['married_brothers']) && isset($input['brothers_married'])) {
            $input['married_brothers'] = $input['brothers_married'] === '3+' ? 3 : (is_numeric($input['brothers_married']) ? (int) $input['brothers_married'] : null);
        }
        if (!isset($input['married_sisters']) && isset($input['sisters_married'])) {
            $input['married_sisters'] = $input['sisters_married'] === '3+' ? 3 : (is_numeric($input['sisters_married']) ? (int) $input['sisters_married'] : null);
        }

        // 13. Community ID / Custom Community Resolution (when user chooses "Other" and supplies text)
        $religionForCommunity = $input['religion'] ?? null;
        $rawCommId = $input['community_id'] ?? $input['caste_id'] ?? null;
        $customCommName = trim((string) (
            $input['community_other'] ??
            $input['custom_community'] ??
            $input['community_name'] ??
            ((!is_numeric($rawCommId) && is_string($rawCommId)) ? $rawCommId : '') ??
            ''
        ));
        if ($customCommName === '') {
            $fallbackCommText = trim((string) ($input['community'] ?? $input['caste'] ?? ''));
            if ($fallbackCommText !== '' && !is_numeric($fallbackCommText)) {
                $customCommName = $fallbackCommText;
            }
        }

        if ($rawCommId !== null && is_numeric($rawCommId) && (int) $rawCommId > 0) {
            $existingComm = Community::find((int) $rawCommId);
            if ($existingComm && strtolower(trim((string) $existingComm->name)) === 'other' && $customCommName !== '' && strtolower($customCommName) !== 'other') {
                $rawCommId = null; // Resolve or create custom community record under selected religion
            } else {
                $input['community_id'] = (int) $rawCommId;
            }
        } else {
            $rawCommId = null;
        }

        if ($rawCommId === null && $customCommName !== '' && strtolower($customCommName) !== 'other' && $religionForCommunity) {
            $religionModel = is_numeric($religionForCommunity)
                ? Religion::find((int) $religionForCommunity)
                : Religion::whereRaw('LOWER(name) = ?', [strtolower(trim((string) $religionForCommunity))])->first();

            if ($religionModel) {
                $matchedComm = Community::where('religion_id', $religionModel->id)
                    ->whereRaw('LOWER(name) = ?', [strtolower($customCommName)])
                    ->first();

                if (!$matchedComm) {
                    $matchedComm = Community::create([
                        'religion_id' => $religionModel->id,
                        'name'        => $customCommName,
                        'slug'        => Str::slug($customCommName) . '-' . $religionModel->id . '-' . Str::lower(Str::random(4)),
                        'sort_order'  => 999,
                        'is_active'   => false,
                    ]);
                }

                $input['community_id'] = $matchedComm->id;
            }
        } elseif (!isset($input['community_id']) && isset($input['community']) && is_numeric($input['community'])) {
            $input['community_id'] = (int) $input['community'];
        }

        // 14. Partner Preferences Array Normalization (e.g., if array of numeric IDs passed)
        if (!empty($input['pref_religion']) && is_array($input['pref_religion'])) {
            $input['pref_religion'] = array_map(function ($val) {
                return is_numeric($val) ? (Religion::find($val)?->name ?? $val) : $val;
            }, $input['pref_religion']);
        }

        if (!empty($input['pref_marital_status']) && is_array($input['pref_marital_status'])) {
            $input['pref_marital_status'] = array_map(function ($val) {
                return is_numeric($val) ? (MaritalStatus::find($val)?->name ?? $val) : $val;
            }, $input['pref_marital_status']);
        }

        if (!empty($input['pref_education']) && is_array($input['pref_education'])) {
            $input['pref_education'] = array_map(function ($val) {
                return is_numeric($val) ? (Qualification::find($val)?->name ?? $val) : $val;
            }, $input['pref_education']);
        }

        if (!empty($input['pref_occupation']) && is_array($input['pref_occupation'])) {
            $input['pref_occupation'] = array_map(function ($val) {
                return is_numeric($val) ? (Occupation::find($val)?->name ?? $val) : $val;
            }, $input['pref_occupation']);
        }

        if (!empty($input['pref_mother_tongue']) && is_array($input['pref_mother_tongue'])) {
            $input['pref_mother_tongue'] = array_map(function ($val) {
                return is_numeric($val) ? (MotherTongue::find($val)?->name ?? $val) : $val;
            }, $input['pref_mother_tongue']);
        }

        return $input;
    }
}

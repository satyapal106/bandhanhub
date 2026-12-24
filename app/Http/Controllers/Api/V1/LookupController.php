<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\BodyType;
use App\Models\Citizenship;
use App\Models\Community;
use App\Models\DietType;
use App\Models\Disability;
use App\Models\EducationField;
use App\Models\EmploymentType;
use App\Models\FamilyStatus;
use App\Models\FamilyType;
use App\Models\FamilyValue;
use App\Models\Height;
use App\Models\Hobby;
use App\Models\IncomeRange;
use App\Models\Industry;
use App\Models\Language;
use App\Models\ManglikStatus;
use App\Models\MaritalStatus;
use App\Models\MotherTongue;
use App\Models\Occupation;
use App\Models\Qualification;
use App\Models\Religion;
use App\Models\ResidentialStatus;
use App\Models\SkinTone;
use App\Models\Weight;
use Illuminate\Http\JsonResponse;

class LookupController extends Controller
{
    /**
     * Get Master Data / Registration Lookup Options for Mobile App
     * GET /api/v1/lookups
     */
    public function index(): JsonResponse
    {
        $heights = Height::where('is_active', true)->orderBy('sort_order')->get(['id', 'name'])
            ->sortBy(function ($item) {
                if (preg_match('/(\d+)\s*(?:ft|\')\s*(\d+)/i', (string) $item->name, $m)) {
                    return ((int) $m[1] * 12) + (int) $m[2];
                }
                return 9999;
            })->values();

        $weights = Weight::where('is_active', true)->orderBy('sort_order')->get(['id', 'name'])
            ->sortBy(function ($item) {
                if (preg_match('/(\d+)/', (string) $item->name, $m)) {
                    return (int) $m[1];
                }
                return 9999;
            })->values();

        return response()->json([
            'status' => true,
            'data'   => [
                'religions'            => Religion::where('is_active', true)->orderBy('sort_order')->get(['id', 'name']),
                'communities'          => Community::with('religion:id,name')->where('is_active', true)->orderBy('name')->get(['id', 'religion_id', 'name']),
                'marital_statuses'     => MaritalStatus::where('is_active', true)->orderBy('sort_order')->get(['id', 'name']),
                'heights'              => $heights,
                'weights'              => $weights,
                'body_types'           => BodyType::where('is_active', true)->orderBy('sort_order')->get(['id', 'name']),
                'skin_tones'           => SkinTone::where('is_active', true)->orderBy('sort_order')->get(['id', 'name']),
                'disabilities'         => Disability::where('is_active', true)->orderBy('sort_order')->get(['id', 'name']),
                'manglik_statuses'     => ManglikStatus::where('is_active', true)->orderBy('sort_order')->get(['id', 'name']),
                'qualifications'       => Qualification::where('is_active', true)->orderBy('sort_order')->get(['id', 'name']),
                'education_fields'     => EducationField::where('is_active', true)->orderBy('sort_order')->get(['id', 'name']),
                'occupations'          => Occupation::where('is_active', true)->orderBy('sort_order')->get(['id', 'name']),
                'industries'           => Industry::where('is_active', true)->orderBy('sort_order')->get(['id', 'name']),
                'income_ranges'        => IncomeRange::where('is_active', true)->orderBy('sort_order')->get(['id', 'name']),
                'employment_types'     => EmploymentType::where('is_active', true)->orderBy('sort_order')->get(['id', 'name']),
                'diet_types'           => DietType::where('is_active', true)->orderBy('sort_order')->get(['id', 'name']),
                'languages'            => Language::where('is_active', true)->orderBy('name')->get(['id', 'name']),
                'mother_tongues'       => MotherTongue::where('is_active', true)->orderBy('name')->get(['id', 'name']),
                'hobbies'              => Hobby::where('is_active', true)->orderBy('sort_order')->get(['id', 'name']),
                'family_values'        => FamilyValue::where('is_active', true)->orderBy('sort_order')->get(['id', 'name']),
                'family_types'         => FamilyType::where('is_active', true)->orderBy('sort_order')->get(['id', 'name']),
                'family_statuses'      => FamilyStatus::where('is_active', true)->orderBy('sort_order')->get(['id', 'name']),
                'residential_statuses' => ResidentialStatus::where('is_active', true)->orderBy('sort_order')->get(['id', 'name']),
                'citizenships'         => Citizenship::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            ],
        ]);
    }
}

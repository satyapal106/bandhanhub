<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\BodyType;
use App\Models\Citizenship;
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
use App\Models\ResidentialStatus;
use App\Models\SkinTone;
use App\Models\Weight;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MasterDataController extends Controller
{
    /**
     * Map of lookup slug/type to Model class & response key
     */
    protected array $modelsMap = [
        'marital-statuses'     => ['model' => MaritalStatus::class,     'key' => 'marital_statuses'],
        'heights'              => ['model' => Height::class,            'key' => 'heights'],
        'weights'              => ['model' => Weight::class,            'key' => 'weights'],
        'body-types'           => ['model' => BodyType::class,          'key' => 'body_types'],
        'skin-tones'           => ['model' => SkinTone::class,          'key' => 'skin_tones'],
        'disabilities'         => ['model' => Disability::class,        'key' => 'disabilities'],
        'manglik-statuses'     => ['model' => ManglikStatus::class,     'key' => 'manglik_statuses'],
        'qualifications'       => ['model' => Qualification::class,     'key' => 'qualifications'],
        'education-fields'     => ['model' => EducationField::class,   'key' => 'education_fields'],
        'occupations'          => ['model' => Occupation::class,        'key' => 'occupations'],
        'industries'           => ['model' => Industry::class,          'key' => 'industries'],
        'income-ranges'        => ['model' => IncomeRange::class,       'key' => 'income_ranges'],
        'employment-types'     => ['model' => EmploymentType::class,    'key' => 'employment_types'],
        'diet-types'           => ['model' => DietType::class,          'key' => 'diet_types'],
        'languages'            => ['model' => Language::class,          'key' => 'languages'],
        'mother-tongues'       => ['model' => MotherTongue::class,      'key' => 'mother_tongues'],
        'hobbies'              => ['model' => Hobby::class,             'key' => 'hobbies'],
        'family-values'        => ['model' => FamilyValue::class,       'key' => 'family_values'],
        'family-types'         => ['model' => FamilyType::class,        'key' => 'family_types'],
        'family-statuses'      => ['model' => FamilyStatus::class,      'key' => 'family_statuses'],
        'residential-statuses' => ['model' => ResidentialStatus::class,'key' => 'residential_statuses'],
        'citizenships'         => ['model' => Citizenship::class,       'key' => 'citizenships'],
    ];

    /**
     * Helper to query and format master data
     */
    protected function fetchMasterData(string $modelClass, Request $request, string $keyName): JsonResponse
    {
        $query = $modelClass::query();

        if ($request->has('is_active')) {
            $query->where('is_active', filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN));
        } else {
            $query->where('is_active', true);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where('name', 'like', "%{$search}%");
        }

        // Default sorting
        if (in_array($keyName, ['hobbies', 'languages', 'mother_tongues', 'citizenships'])) {
            $query->orderBy('name');
        } else {
            $query->orderBy('sort_order')->orderBy('name');
        }

        if ($request->boolean('paginate')) {
            $perPage = (int) $request->get('per_page', 20);
            $paginated = $query->paginate($perPage);

            return response()->json([
                'status'  => true,
                'message' => ucfirst(str_replace('_', ' ', $keyName)) . ' retrieved successfully.',
                'data'    => [
                    $keyName       => $paginated->items(),
                    'current_page' => $paginated->currentPage(),
                    'last_page'    => $paginated->lastPage(),
                    'per_page'     => $paginated->perPage(),
                    'total'        => $paginated->total(),
                ],
            ]);
        }

        $data = $query->get(['id', 'name']);

        // Ensure strict numeric ordering for heights (4ft 0in..7ft 0in) and weights (kg)
        if ($keyName === 'heights') {
            $data = $data->sortBy(function ($item) {
                if (preg_match('/(\d+)\s*(?:ft|\')\s*(\d+)/i', (string) $item->name, $m)) {
                    return ((int) $m[1] * 12) + (int) $m[2];
                }
                return 9999;
            })->values();
        } elseif ($keyName === 'weights') {
            $data = $data->sortBy(function ($item) {
                if (preg_match('/(\d+)/', (string) $item->name, $m)) {
                    return (int) $m[1];
                }
                return 9999;
            })->values();
        }

        return response()->json([
            'status'  => true,
            'message' => ucfirst(str_replace('_', ' ', $keyName)) . ' retrieved successfully.',
            'count'   => $data->count(),
            'data'    => [
                $keyName => $data,
            ],
        ]);
    }

    /**
     * Generic dynamic lookup fetcher by slug
     * GET /api/v1/lookups/{type}
     */
    public function showLookup(Request $request, string $type): JsonResponse
    {
        $slug = strtolower(trim($type));

        if (!isset($this->modelsMap[$slug])) {
            return response()->json([
                'status'  => false,
                'message' => "Invalid lookup type '{$type}'. Available types: " . implode(', ', array_keys($this->modelsMap)),
            ], 404);
        }

        $config = $this->modelsMap[$slug];
        return $this->fetchMasterData($config['model'], $request, $config['key']);
    }

    // ─── Individual Endpoint Handlers ───

    public function maritalStatuses(Request $request): JsonResponse
    {
        return $this->fetchMasterData(MaritalStatus::class, $request, 'marital_statuses');
    }

    public function heights(Request $request): JsonResponse
    {
        return $this->fetchMasterData(Height::class, $request, 'heights');
    }

    public function weights(Request $request): JsonResponse
    {
        return $this->fetchMasterData(Weight::class, $request, 'weights');
    }

    public function bodyTypes(Request $request): JsonResponse
    {
        return $this->fetchMasterData(BodyType::class, $request, 'body_types');
    }

    public function skinTones(Request $request): JsonResponse
    {
        return $this->fetchMasterData(SkinTone::class, $request, 'skin_tones');
    }

    public function disabilities(Request $request): JsonResponse
    {
        return $this->fetchMasterData(Disability::class, $request, 'disabilities');
    }

    public function manglikStatuses(Request $request): JsonResponse
    {
        return $this->fetchMasterData(ManglikStatus::class, $request, 'manglik_statuses');
    }

    public function qualifications(Request $request): JsonResponse
    {
        return $this->fetchMasterData(Qualification::class, $request, 'qualifications');
    }

    public function educationFields(Request $request): JsonResponse
    {
        return $this->fetchMasterData(EducationField::class, $request, 'education_fields');
    }

    public function occupations(Request $request): JsonResponse
    {
        return $this->fetchMasterData(Occupation::class, $request, 'occupations');
    }

    public function industries(Request $request): JsonResponse
    {
        return $this->fetchMasterData(Industry::class, $request, 'industries');
    }

    public function incomeRanges(Request $request): JsonResponse
    {
        return $this->fetchMasterData(IncomeRange::class, $request, 'income_ranges');
    }

    public function employmentTypes(Request $request): JsonResponse
    {
        return $this->fetchMasterData(EmploymentType::class, $request, 'employment_types');
    }

    public function dietTypes(Request $request): JsonResponse
    {
        return $this->fetchMasterData(DietType::class, $request, 'diet_types');
    }

    public function languages(Request $request): JsonResponse
    {
        return $this->fetchMasterData(Language::class, $request, 'languages');
    }

    public function motherTongues(Request $request): JsonResponse
    {
        return $this->fetchMasterData(MotherTongue::class, $request, 'mother_tongues');
    }

    public function hobbies(Request $request): JsonResponse
    {
        return $this->fetchMasterData(Hobby::class, $request, 'hobbies');
    }

    public function familyValues(Request $request): JsonResponse
    {
        return $this->fetchMasterData(FamilyValue::class, $request, 'family_values');
    }

    public function familyTypes(Request $request): JsonResponse
    {
        return $this->fetchMasterData(FamilyType::class, $request, 'family_types');
    }

    public function familyStatuses(Request $request): JsonResponse
    {
        return $this->fetchMasterData(FamilyStatus::class, $request, 'family_statuses');
    }

    public function residentialStatuses(Request $request): JsonResponse
    {
        return $this->fetchMasterData(ResidentialStatus::class, $request, 'residential_statuses');
    }

    public function citizenships(Request $request): JsonResponse
    {
        return $this->fetchMasterData(Citizenship::class, $request, 'citizenships');
    }
}

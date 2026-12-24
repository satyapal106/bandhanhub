<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePartnerPreferenceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'age_min'             => 'nullable|integer|min:18|max:80',
            'age_max'             => 'nullable|integer|min:18|max:80|gte:age_min',
            'height_min'          => 'nullable|string|max:20',
            'height_max'          => 'nullable|string|max:20',
            'marital_status'      => 'nullable|array',
            'religion'            => 'nullable|array',
            'community_ids'       => ['nullable', 'array', new \App\Rules\CommunityBelongsToReligion($this->input('religion'))],
            'mother_tongue'       => 'nullable|array',
            'education'           => 'nullable|array',
            'occupation'          => 'nullable|array',
            'industry'            => 'nullable|array',
            'preferred_countries' => 'nullable|array',
            'preferred_states'    => 'nullable|array',
            'preferred_cities'    => 'nullable|array',
            'diet'                => 'nullable|string|max:50',
            'smoking'             => 'nullable|string|max:50',
            'drinking'            => 'nullable|string|max:50',
            'family_type'         => 'nullable|string|max:50',
            'family_values'       => 'nullable|string|max:50',
            'priorities'          => 'nullable|array',
            'priorities.*'        => 'string|in:must_have,preferred,doesnt_matter',
        ];
    }
}

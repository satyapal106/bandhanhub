<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SearchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'looking_for'    => 'nullable|string|in:male,female,groom,bride',
            'age_from'       => 'nullable|integer|min:18|max:100',
            'age_to'         => 'nullable|integer|min:18|max:100',
            'religion'       => 'nullable|string|max:100',
            'community_id'   => ['nullable', 'integer', 'exists:communities,id', new \App\Rules\CommunityBelongsToReligion($this->input('religion'))],
            'mother_tongue'  => 'nullable|string|max:100',
            'marital_status' => 'nullable|string|max:50',
            'education'      => 'nullable|string|max:100',
            'profession'     => 'nullable|string|max:100',
            'city'           => 'nullable|string|max:100',
            'state'          => 'nullable|string|max:100',
            'country'        => 'nullable|string|max:100',
            'diet'           => 'nullable|string|max:50',
            'income'         => 'nullable|string|max:50',
            'with_photo'     => 'nullable|boolean',
            'verified_only'  => 'nullable|boolean',
            'premium_only'   => 'nullable|boolean',
            'sort'           => 'nullable|string|in:newest,oldest,completion,score',
            'q'              => 'nullable|string|max:100',
        ];
    }
}

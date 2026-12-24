<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'profile_for'     => 'required|string|max:50',
            'name'            => 'required|string|max:150',
            'gender'          => 'required|in:male,female',
            'dob'             => 'required|date|before:-18 years',
            'marital_status'  => 'required|string|max:50',
            'religion'        => 'required|string|max:100',
            'community_id'    => ['nullable', 'exists:communities,id', new \App\Rules\CommunityBelongsToReligion($this->input('religion'))],
            'mother_tongue'   => 'nullable|string|max:100',
            'height'          => 'nullable|string|max:50',
            'weight'          => 'nullable|string|max:50',
            'body_type'       => 'nullable|string|max:50',
            'diet'            => 'nullable|string|max:50',
            
            // Education & Career
            'education'       => 'required|string|max:100',
            'education_field' => 'nullable|string|max:100',
            'college'         => 'nullable|string|max:200',
            'occupation'      => 'required|string|max:100',
            'industry'        => 'nullable|string|max:100',
            'job_title'       => 'nullable|string|max:200',
            'company'         => 'nullable|string|max:200',
            'income'          => 'nullable|string|max:50',
            
            // Work Location
            'country'         => 'required|string|max:100',
            'state'           => 'required|string|max:100',
            'city'            => 'required|string|max:100',
        ];
    }

    public function messages(): array
    {
        return [
            'dob.before'           => 'You must be at least 18 years old to register.',
            'profile_for.required' => 'Please select who you are creating this profile for.',
        ];
    }
}

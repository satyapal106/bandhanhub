<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreFamilyDetailsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'family_type'       => 'nullable|string|max:50',
            'family_values'     => 'nullable|string|max:50',
            'family_status'     => 'nullable|string|max:50',
            'father_occupation' => 'nullable|string|max:100',
            'mother_occupation' => 'nullable|string|max:100',
            'brothers_count'    => 'nullable|integer|min:0|max:20',
            'married_brothers'   => 'nullable|integer|min:0|max:20',
            'sisters_count'     => 'nullable|integer|min:0|max:20',
            'married_sisters'    => 'nullable|integer|min:0|max:20',
            'native_place'      => 'nullable|string|max:150',
            'family_location'   => 'nullable|string|max:150',
            'smoking'           => 'nullable|string|max:50',
            'drinking'          => 'nullable|string|max:50',
            'hobbies'           => 'nullable|array|max:7',
            'hobbies.*'         => 'string|max:100',
            'about'             => 'nullable|string|max:500',
        ];
    }
}

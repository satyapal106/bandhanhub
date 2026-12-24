<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreHoroscopeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'birth_time'  => 'nullable|string|max:20',
            'birth_place' => 'nullable|string|max:150',
            'rashi'       => 'nullable|string|max:50',
            'nakshatra'   => 'nullable|string|max:50',
            'manglik'     => 'nullable|string|max:30',
            'gotra'       => 'nullable|string|max:100',
        ];
    }
}

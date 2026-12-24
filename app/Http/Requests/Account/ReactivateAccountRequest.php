<?php

namespace App\Http\Requests\Account;

use Illuminate\Foundation\Http\FormRequest;

class ReactivateAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'phone'              => ['required_without:mobile', 'nullable', 'string', 'max:20'],
            'mobile'             => ['required_without:phone', 'nullable', 'string', 'max:20'],
            'reactivation_token' => ['required', 'string', 'min:32'],
            'challenge_id'       => ['nullable', 'uuid'],
            'confirm'            => ['required', 'accepted'],
            'device_name'        => ['nullable', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'confirm.required' => 'Please explicitly confirm account reactivation.',
            'confirm.accepted' => 'Please explicitly confirm account reactivation.',
        ];
    }
}

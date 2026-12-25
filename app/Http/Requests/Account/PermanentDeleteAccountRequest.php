<?php

namespace App\Http\Requests\Account;

use Illuminate\Foundation\Http\FormRequest;

class PermanentDeleteAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ($this->user('sanctum') ?? $this->user()) !== null;
    }

    public function rules(): array
    {
        return [
            'otp'          => ['required', 'string', 'size:6'],
            'challenge_id' => ['nullable', 'uuid'],
            'confirm'      => ['required', 'accepted'],
            'reason_code'  => ['nullable', 'string', 'max:64'],
            'reason'       => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'otp.required'     => 'A 6-digit deletion verification OTP is required.',
            'otp.size'         => 'The verification OTP must be exactly 6 digits.',
            'confirm.required' => 'Final explicit confirmation is required to permanently delete your account.',
            'confirm.accepted' => 'Final explicit confirmation is required to permanently delete your account.',
        ];
    }
}

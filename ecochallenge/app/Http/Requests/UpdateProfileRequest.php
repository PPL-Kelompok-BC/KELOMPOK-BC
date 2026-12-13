<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesAccountFields;

class UpdateProfileRequest extends AuthenticatedRequest
{
    use ValidatesAccountFields;

    public function rules(): array
    {
        return $this->accountRules($this->user()->getKey());
    }

    public function attributes(): array
    {
        return $this->accountAttributes();
    }

    public function messages(): array
    {
        return $this->accountMessages() + [
            'email.unique' => 'Email sudah dipakai akun lain.',
        ];
    }
}

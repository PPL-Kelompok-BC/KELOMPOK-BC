<?php

namespace App\Http\Requests\Auth;

use App\Http\Requests\Concerns\ValidatesAccountFields;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    use ValidatesAccountFields;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return $this->accountRules() + [
            'password' => ['required', 'confirmed', Password::min(8)],
        ];
    }

    public function attributes(): array
    {
        return $this->accountAttributes() + [
            'password' => 'kata sandi',
        ];
    }

    public function messages(): array
    {
        return $this->accountMessages() + [
            'email.unique' => 'Email sudah terdaftar. Gunakan email lain atau masuk.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak sama.',
            'password.min' => 'Kata sandi minimal :min karakter.',
        ];
    }
}

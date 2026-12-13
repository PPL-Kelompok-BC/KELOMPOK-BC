<?php

namespace App\Http\Requests\Concerns;

use Illuminate\Validation\Rule;

/** Aturan nama, username, dan email yang dipakai registrasi dan ubah profil. */
trait ValidatesAccountFields
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'username' => strtolower(trim((string) $this->input('username'))),
            'email' => strtolower(trim((string) $this->input('email'))),
        ]);
    }

    /** $ignoreUserId: akun yang username dan emailnya boleh tetap sama (saat ubah profil). */
    protected function accountRules(?int $ignoreUserId = null): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'username' => [
                'required', 'string', 'min:3', 'max:30', 'regex:/^[a-z0-9_.]+$/',
                Rule::unique('users', 'username')->ignore($ignoreUserId),
            ],
            'email' => [
                'required', 'string', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($ignoreUserId),
            ],
        ];
    }

    protected function accountAttributes(): array
    {
        return [
            'name' => 'nama',
            'username' => 'username',
            'email' => 'email',
        ];
    }

    protected function accountMessages(): array
    {
        return [
            'required' => ':Attribute wajib diisi.',
            'max' => ':Attribute maksimal :max karakter.',
            'username.min' => 'Username minimal :min karakter.',
            'username.regex' => 'Username hanya boleh berisi huruf kecil, angka, titik, dan garis bawah.',
            'username.unique' => 'Username sudah dipakai. Pilih username lain.',
            'email.email' => 'Format email tidak valid.',
        ];
    }
}

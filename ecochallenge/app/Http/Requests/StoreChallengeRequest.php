<?php

namespace App\Http\Requests;

/**
 * PBI-09: Validasi tambah challenge baru.
 */
class StoreChallengeRequest extends ChallengeRequest
{
    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        $rules = $this->commonRules();

        // Challenge baru hanya boleh masuk ke kategori yang aktif.
        $rules['category_id'][] = 'exists:categories,id,is_active,1';
        $rules['is_active'] = ['sometimes', 'boolean'];

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...$this->commonMessages(),
            'category_id.exists' => 'Kategori tidak ditemukan atau tidak aktif.',
        ];
    }
}

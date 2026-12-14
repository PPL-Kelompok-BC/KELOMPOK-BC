<?php

namespace App\Http\Requests;

/**
 * PBI-10: Validasi perubahan data challenge.
 */
class UpdateChallengeRequest extends ChallengeRequest
{
    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        $rules = $this->commonRules();

        // Saat diubah, kategori lama yang sudah nonaktif tetap boleh dipertahankan.
        $rules['category_id'][] = 'exists:categories,id';

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...$this->commonMessages(),
            'category_id.exists' => 'Kategori tidak ditemukan.',
            'points.integer' => 'Poin harus berupa angka bulat.',
        ];
    }
}
